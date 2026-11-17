<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * A published article was saved again without a typed update (a logged typo fix or a metadata change).
 * Listeners (search, IndexNow, sitemaps, newsletters) run on the queue.
 */
final readonly class ArticleEdited
{
    public function __construct(public int $articleId, public string $locale) {}
}
