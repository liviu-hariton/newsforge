<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * An article became visible to readers (published now or a scheduled time came).
 * Listeners (search, IndexNow, sitemaps, newsletters) run on the queue.
 */
final readonly class ArticlePublished
{
    public function __construct(public int $articleId, public string $locale) {}
}
