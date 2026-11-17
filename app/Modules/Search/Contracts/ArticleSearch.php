<?php

declare(strict_types=1);

namespace App\Modules\Search\Contracts;

use App\Modules\Search\Data\SearchQuery;
use App\Modules\Search\Data\SearchResult;

/**
 * Story search behind one contract (PLAN › Search): PostgreSQL full-text
 * always, Typesense or Meilisearch as drivers. Callers get story ids in rank
 * order and load the stories through Content, which shows only live ones.
 */
interface ArticleSearch
{
    public function search(SearchQuery $query): SearchResult;

    /** Brings one story's index entry up to date, or removes it when the story is not live. */
    public function index(int $articleId): void;

    /** Rebuilds the whole index without search ever going empty. Returns the number of stories indexed. */
    public function rebuild(): int;

    /**
     * Stories whose index entry is missing, stale or left over.
     *
     * @return list<int>
     */
    public function drift(): array;
}
