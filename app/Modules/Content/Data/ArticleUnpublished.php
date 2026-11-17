<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * An article was taken down; its address now answers 410.
 * Listeners (search, IndexNow, sitemaps, newsletters) run on the queue.
 */
final readonly class ArticleUnpublished
{
    public function __construct(public int $articleId, public string $locale) {}
}
