<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Data;

use Carbon\CarbonImmutable;

/**
 * What the structured data builder needs about an article. Only real values:
 * a missing one is left out of the markup, never invented.
 */
final readonly class ArticleMarkup
{
    /**
     * @param  list<array{name: string, url: string|null, jobTitle?: string|null}>  $authors
     * @param  list<string>  $images  absolute URLs, widest first
     * @param  list<string>  $keywords
     * @param  list<array{name: string, url: string|null}>  $trail  breadcrumbs, root first
     * @param  list<array{name: string, uri: string}>  $subjects  IPTC Media Topics (about)
     * @param  array{start: CarbonImmutable|null, end: CarbonImmutable|null, updates: list<array{id: int, headline: string|null, body: string, published: CarbonImmutable}>}|null  $live
     */
    public function __construct(
        public string $schemaType,
        public string $headline,
        public ?string $description,
        public string $url,
        public string $locale,
        public CarbonImmutable $published,
        public ?CarbonImmutable $modified,
        public array $authors,
        public array $images = [],
        public ?string $section = null,
        public array $keywords = [],
        public int $wordCount = 0,
        public bool $isPremium = false,
        /** CSS selector of the gated part, for hasPart (Google's subscription markup). */
        public ?string $gatedSelector = null,
        public array $trail = [],
        public ?string $sponsor = null,
        /** Live coverage: start, end and the latest posts (LiveBlogPosting). */
        public ?array $live = null,
        public array $subjects = [],
    ) {}
}
