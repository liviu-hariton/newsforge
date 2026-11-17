<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Data\ArticleDocument;
use Closure;

/**
 * Live stories for the search index (PLAN › Search). Drafts, scheduled,
 * embargoed and taken-down stories are never returned, so they never reach
 * an index.
 */
interface ArticleDocuments
{
    /** Null when the story is not live (or gone): its index entry must go. */
    public function find(int $id): ?ArticleDocument;

    /** @param Closure(list<ArticleDocument>): void $each called with every live story, in batches */
    public function each(Closure $each, int $size = 200): void;
}
