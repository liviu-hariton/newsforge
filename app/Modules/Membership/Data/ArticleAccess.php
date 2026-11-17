<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** What the access policy needs to know about an article. */
final readonly class ArticleAccess
{
    public function __construct(
        public int $articleId,
        public bool $isPremium,
        public ?int $categoryId,
        public string $genre,
        public string $locale,
    ) {}
}
