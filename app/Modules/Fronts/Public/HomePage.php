<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Public;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Fronts\Models\Front;
use App\Modules\Fronts\Support\FrontBuilder;
use App\Modules\Fronts\Support\HeadlineTests;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An edition's front page ("/", "/en"). Before the first story is published
 * it is a holding page that stays out of search indexes.
 */
final readonly class HomePage implements SlugHandler
{
    public function __construct(
        private FrontBuilder $fronts,
        private HeadlineTests $headlines,
        private Articles $articles,
        private Newsroom $newsroom,
        private Editions $editions,
        private StructuredData $schema,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $locale = $match->locale;
        $identity = $this->newsroom->identity($locale);

        if ($this->articles->count(new ArticleQuery(locale: $locale, limit: 1)) === 0) {
            return response()->view('fronts.holding', ['newsroom' => $identity->name]);
        }

        $front = $this->fronts->build(Front::HOME, null, $locale);
        $homes = [];

        foreach ($this->editions->enabled() as $edition) {
            $homes[$edition] = url($this->editions->prefix($edition) ?: '/');
        }

        return response()->view('public.front', [
            'title' => $identity->name,
            'description' => $identity->tagline,
            'canonical' => $homes[$locale] ?? url('/'),
            'alternates' => $homes,
            'heading' => null,
            'intro' => null,
            'sections' => $this->headlines->apply($front['sections'], $request),
            'media' => $front['media'],
            'list' => [],
            'page' => 1,
            'pages' => 1,
            'jsonLd' => $this->schema->home($locale),
        ]);
    }
}
