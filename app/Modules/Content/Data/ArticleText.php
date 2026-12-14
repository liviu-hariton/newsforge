<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/** A story's text as HTML, whole or up to its teaser. */
final readonly class ArticleText
{
    public function __construct(
        public string $html,
        public int $wordCount,
        /** False when the text stops at the teaser. */
        public bool $full,
    ) {}
}
