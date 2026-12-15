<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Http\Controllers;

use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Storylines\Library\DatabaseStorylines;
use App\Modules\Storylines\Models\Storyline;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The public timeline of a developing story: what we know, then every story
 * in it, newest first, grouped by day. Only live stories appear; a
 * storyline with none is not a page.
 */
final readonly class StorylinePageController
{
    public function __construct(private DatabaseStorylines $storylines, private StructuredData $schema) {}

    public function index(Request $request, Editions $editions): View
    {
        $locale = $this->locale($request, $editions);
        $items = [];

        foreach (Storyline::query()->where('locale', $locale)->orderByRaw("status = 'active' desc")->latest('updated_at')->limit(100)->get() as $storyline) {
            $stories = $this->storylines->live($storyline);

            if ($stories !== []) {
                $items[] = ['storyline' => $storyline, 'latest' => $stories[0], 'count' => count($stories)];
            }
        }

        $url = url(Storyline::word($locale));

        return view('public.storylines.index', ['items' => $items, 'url' => $url, 'jsonLd' => $this->schema->collection(__('storylines.public.title'), $url, __('storylines.public.intro'))]);
    }

    public function show(Request $request, Editions $editions, string $slug): View|RedirectResponse
    {
        $locale = $this->locale($request, $editions);
        $storyline = Storyline::query()->where('locale', $locale)->where('slug', $slug)->first()
            ?? Storyline::query()->where('locale', $locale)->whereJsonContains('previous_slugs', $slug)->first();
        abort_unless($storyline instanceof Storyline, 404);

        if ($storyline->slug !== $slug) {
            return redirect()->to($storyline->url(), 301);
        }

        $stories = $this->storylines->live($storyline);
        abort_if($stories === [], 404);
        $tz = config()->string('app.timezone');
        $days = [];

        foreach ($stories as $story) {
            $days[$story->publishedAt->timezone($tz)->toDateString()][] = $story;
        }

        $trail = [['name' => __('storylines.public.title'), 'url' => url(Storyline::word($locale))]];

        return view('public.storylines.show', [
            'storyline' => $storyline,
            'days' => $days,
            'count' => count($stories),
            'updated' => $this->updated($storyline, $stories[0]),
            'jsonLd' => $this->schema->collection($storyline->title, $storyline->url(), Str::limit((string) $storyline->summary, 300) ?: null, $trail),
        ]);
    }

    private function updated(Storyline $storyline, ArticleSummary $latest): CarbonImmutable
    {
        return $latest->publishedAt->greaterThan($storyline->updated_at) ? $latest->publishedAt : $storyline->updated_at;
    }

    /** The language follows the path word: "cronologie" is Romanian, "timeline" English. */
    private function locale(Request $request, Editions $editions): string
    {
        $word = explode('/', trim($request->path(), '/'))[0];
        $locale = array_search($word, Storyline::WORDS, true);
        $locale = is_string($locale) && $editions->isEnabled($locale) ? $locale : null;
        abort_if($locale === null, 404);
        app()->setLocale($locale);

        return $locale;
    }
}
