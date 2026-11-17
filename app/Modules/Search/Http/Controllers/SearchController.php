<?php

declare(strict_types=1);

namespace App\Modules\Search\Http\Controllers;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\Authors;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\Genre;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Contracts\SearchPages;
use App\Modules\Search\Data\SearchQuery;
use App\Modules\Search\Data\SearchResult;
use App\Modules\Search\Data\SearchSort;
use App\Modules\Taxonomy\Contracts\Terms;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * The public archive search (PLAN › Search). Results show the headline and
 * standfirst only: a premium story is found by its text, but its text never
 * appears in a result. Not indexed by search engines (noindex, follow).
 */
final class SearchController
{
    public const int PER_PAGE = 20;

    /** Period choices, in days. */
    public const array PERIODS = ['day' => 1, 'week' => 7, 'month' => 31, 'year' => 366];

    public function __invoke(Request $request, ArticleSearch $search, Articles $articles, Terms $terms, Authors $authors, Editions $editions, SearchPages $pages, ?string $edition = null): Response
    {
        $locale = $editions->default();

        if ($edition !== null) {
            abort_unless($editions->isEnabled($edition) && $edition !== $locale, 404);
            $locale = $edition;
        }

        app()->setLocale($locale);

        $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'section' => ['nullable', 'integer', 'min:1'],
            'author' => ['nullable', 'integer', 'min:1'],
            'genre' => ['nullable', Rule::enum(Genre::class)],
            'period' => ['nullable', Rule::in(array_keys(self::PERIODS))],
            'sort' => ['nullable', Rule::enum(SearchSort::class)],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $text = $request->string('q')->trim()->value();
        $filters = array_filter([
            'section' => $request->filled('section') ? $request->integer('section') : null,
            'author' => $request->filled('author') ? $request->integer('author') : null,
            'genre' => $request->filled('genre') ? $request->string('genre')->value() : null,
            'period' => $request->filled('period') ? $request->string('period')->value() : null,
        ], static fn (mixed $value): bool => $value !== null);
        $sort = SearchSort::tryFrom($request->string('sort')->value()) ?? SearchSort::Relevance;
        $page = max(1, $request->integer('page', 1));
        $searched = $text !== '' || $filters !== [];

        $result = $searched ? $search->search(new SearchQuery(
            text: $text,
            locale: $locale,
            categoryId: $filters['section'] ?? null,
            authorId: $filters['author'] ?? null,
            genre: $filters['genre'] ?? null,
            since: isset($filters['period']) ? CarbonImmutable::now()->subDays(self::PERIODS[$filters['period']]) : null,
            sort: $sort,
            page: $page,
            perPage: self::PER_PAGE,
        )) : new SearchResult([], 0);

        $stories = $articles->many($result->articleIds);
        $sections = [];

        foreach ($terms->many(Terms::CATEGORY, array_values(array_unique(array_filter(array_map(static fn (ArticleSummary $s): ?int => $s->categoryId, $stories)))), $locale) as $term) {
            $sections[$term->id] = $term;
        }

        $base = $pages->url($locale);
        $query = array_filter(['q' => $text, ...$filters, 'sort' => $sort === SearchSort::Relevance ? null : $sort->value], static fn (mixed $value): bool => $value !== null && $value !== '');

        return response()->view('search.page', [
            'locale' => $locale,
            'text' => $text,
            'filters' => $filters,
            'sort' => $sort,
            'searched' => $searched,
            'result' => $result,
            'stories' => $stories,
            'sections' => $sections,
            'page' => $page,
            'pages' => (int) min(500, ceil($result->total / self::PER_PAGE)),
            'base' => $base,
            'query' => $query,
            'categories' => array_values(array_filter($terms->categoryTree($locale), static fn (array $row): bool => $row['depth'] <= 1)),
            'authors' => $authors->active(),
            'genres' => Genre::cases(),
            'periods' => array_keys(self::PERIODS),
            'alternates' => array_combine($editions->enabled(), array_map(static fn (string $l): string => $pages->url($l), $editions->enabled())),
        ]);
    }
}
