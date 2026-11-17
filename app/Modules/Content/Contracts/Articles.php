<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use DateTimeInterface;

/**
 * Published articles for other modules (fronts, distribution, search,
 * newsletters, analytics). Only live articles: published, time come.
 */
interface Articles
{
    /** @return list<ArticleSummary> */
    public function query(ArticleQuery $query): array;

    public function count(ArticleQuery $query): int;

    public function find(int $id): ?ArticleSummary;

    /**
     * @param  list<int>  $ids
     * @return list<ArticleSummary> in the order of $ids, live ones only
     */
    public function many(array $ids): array;

    /**
     * Live articles changed since a time, for sitemaps, IndexNow and feeds.
     *
     * @return list<ArticleSummary>
     */
    public function publishedSince(DateTimeInterface $since, ?string $locale = null, int $limit = 1000): array;
}
