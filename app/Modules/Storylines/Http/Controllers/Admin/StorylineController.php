<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Storylines\Actions\AttachStory;
use App\Modules\Storylines\Actions\SaveStoryline;
use App\Modules\Storylines\Library\DatabaseStorylines;
use App\Modules\Storylines\Models\Storyline;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin → Storylines (storylines.manage): developing stories and the stories in each. */
final readonly class StorylineController
{
    public function index(Editions $editions): View
    {
        $counts = [];

        foreach (DB::table('storyline_articles')->selectRaw('storyline_id, count(*) as total')->groupBy('storyline_id')->get() as $row) {
            if (is_numeric($row->storyline_id) && is_numeric($row->total)) {
                $counts[(int) $row->storyline_id] = (int) $row->total;
            }
        }

        return view('storylines.index', [
            'storylines' => Storyline::query()->orderByRaw("status = 'active' desc")->latest('updated_at')->paginate(30),
            'counts' => $counts,
            'locales' => $editions->enabled(),
            'default' => $editions->default(),
        ]);
    }

    public function store(Request $request, SaveStoryline $save, Editions $editions): RedirectResponse
    {
        $storyline = $save->handle(new Storyline, $this->data($request, $editions), $this->userId($request));

        return to_route('admin.storylines.edit', $storyline)->with('status', __('storylines.admin.created'));
    }

    public function edit(Request $request, Storyline $storyline, DatabaseStorylines $storylines, Articles $articles): View
    {
        $stories = $articles->many($storyline->articleIds());
        usort($stories, static fn (ArticleSummary $a, ArticleSummary $b): int => $b->publishedAt <=> $a->publishedAt);
        $q = trim($request->string('q')->value());
        $inside = array_flip($storyline->articleIds());
        $found = $q === '' ? [] : array_values(array_filter($articles->search($q, $storyline->locale, 10), static fn (ArticleSummary $s): bool => ! isset($inside[$s->id])));

        return view('storylines.edit', [
            'storyline' => $storyline,
            'stories' => $stories,
            'hidden' => count($inside) - count($stories),
            'q' => $q,
            'found' => $found,
            'live' => $storylines->live($storyline) !== [],
        ]);
    }

    public function update(Request $request, SaveStoryline $save, Editions $editions, Storyline $storyline): RedirectResponse
    {
        $save->handle($storyline, $this->data($request, $editions));

        return to_route('admin.storylines.edit', $storyline)->with('status', __('storylines.admin.saved'));
    }

    public function attach(Request $request, AttachStory $attach, Articles $articles, Storyline $storyline): RedirectResponse
    {
        $request->validateWithBag('attach', ['article_id' => ['required', 'integer', 'min:1']]);
        $story = $articles->find($request->integer('article_id'));

        if (! $story instanceof ArticleSummary) {
            return back()->withErrors(['article_id' => __('storylines.admin.no_story')], 'attach');
        }

        $attach->handle($storyline, $story->id, $this->userId($request));

        return to_route('admin.storylines.edit', $storyline)->with('status', __('storylines.admin.attached', ['headline' => $story->headline]));
    }

    public function detach(AttachStory $attach, Storyline $storyline, int $article): RedirectResponse
    {
        $attach->detach($storyline, $article);

        return back()->with('status', __('storylines.admin.detached'));
    }

    public function destroy(Storyline $storyline): RedirectResponse
    {
        $storyline->delete();

        return to_route('admin.storylines.index')->with('status', __('storylines.admin.deleted'));
    }

    private function userId(Request $request): ?int
    {
        $user = $request->user();

        return $user instanceof User ? $user->id : null;
    }

    /** @return array{title: string, slug: string|null, summary: string|null, status: string, locale: string} */
    private function data(Request $request, Editions $editions): array
    {
        $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:170', 'regex:/^[a-z0-9-]*$/'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(Storyline::STATUSES)],
            'locale' => ['required', Rule::in($editions->enabled())],
        ]);

        return [
            'title' => $request->string('title')->trim()->value(),
            'slug' => $request->filled('slug') ? $request->string('slug')->value() : null,
            'summary' => $request->filled('summary') ? $request->string('summary')->trim()->value() : null,
            'status' => $request->string('status')->value(),
            'locale' => $request->string('locale')->value(),
        ];
    }
}
