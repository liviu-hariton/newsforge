<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Public;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Fronts\Support\FrontBuilder;
use App\Modules\Fronts\Support\HeadlineTests;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Taxonomy\Data\TermData;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A category, tag or topic page: its front (a category's lead stories) on
 * the first page, then every story, with real paginated URLs underneath any
 * infinite scroll. A series reads oldest first, numbered.
 */
final readonly class TermPage implements SlugHandler
{
    public const int PER_PAGE = 20;

    public function __construct(
        private Terms $terms,
        private Articles $articles,
        private FrontBuilder $fronts,
        private HeadlineTests $headlines,
        private MediaLibrary $media,
        private SlugRegistry $slugs,
        private StructuredData $schema,
        private Newsroom $newsroom,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $term = $this->terms->find($match->type, $match->id, $match->locale);
        abort_if(! $term instanceof TermData, 404);

        $locale = $match->locale;
        $page = max(1, $request->integer('page', 1));
        $categoryIds = $match->type === Terms::CATEGORY ? $this->terms->categoryWithDescendants($term->id) : [];
        $front = $page === 1 && $match->type === Terms::CATEGORY ? $this->fronts->build(Terms::CATEGORY, $term->id, $locale, $categoryIds) : ['sections' => [], 'media' => [], 'used' => []];
        $query = new ArticleQuery(
            locale: $locale,
            categoryIds: $categoryIds,
            tagId: $match->type === Terms::TAG ? $term->id : null,
            topicId: $match->type === Terms::TOPIC ? $term->id : null,
            excludeIds: $front['used'],
            limit: self::PER_PAGE,
            offset: ($page - 1) * self::PER_PAGE,
            oldestFirst: $term->isSeries,
        );
        $total = $this->articles->count($query);
        $pages = (int) max(1, ceil($total / self::PER_PAGE));
        abort_if($page > $pages, 404);

        $list = $this->articles->query($query);
        $canonical = (string) $term->url;
        $trail = $match->type === Terms::CATEGORY ? $this->terms->categoryTrail($term->id, $locale) : [];

        return response()->view('public.front', [
            'title' => ($term->seoTitle ?? $term->name).($page > 1 ? ' · '.__('content.public.page_of', ['page' => $page, 'pages' => $pages]) : ''),
            // Every indexable page has a description: the term's own, or one that names it.
            'description' => $term->seoDescription ?? $term->description ?? (string) __('fronts.term_description.'.$match->type, ['name' => $term->name, 'site' => $this->newsroom->identity()->name]),
            'canonical' => $page === 1 ? $canonical : $canonical.'?page='.$page,
            'alternates' => $page === 1 ? $this->slugs->urls($match->type, $term->id) : [],
            'heading' => $term->name,
            'follow' => ['type' => $match->type, 'id' => $term->id, 'name' => $term->name],
            'intro' => $page === 1 ? $term->description : null,
            'trail' => $trail,
            'jsonLd' => $this->schema->collection($term->name, $canonical, $term->description, array_map(static fn (TermData $t): array => ['name' => $t->name, 'url' => $t->url], array_slice($trail, 0, -1))),
            'sections' => $this->headlines->apply($front['sections'], $request),
            'media' => $front['media'] + $this->media->many(array_values(array_filter(array_map(static fn (ArticleSummary $s): ?int => $s->leadMediaId, $list))), $locale),
            'list' => $list,
            'numbered' => $term->isSeries,
            'offset' => ($page - 1) * self::PER_PAGE,
            'page' => $page,
            'pages' => $pages,
            'base' => $canonical,
        ]);
    }
}
