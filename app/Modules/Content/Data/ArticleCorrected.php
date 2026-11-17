<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * A correction, clarification or update was added: dateModified moved.
 * Listeners (search, IndexNow, sitemaps, newsletters) run on the queue.
 */
final readonly class ArticleCorrected
{
    public function __construct(public int $articleId, public string $locale) {}
}
