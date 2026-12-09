<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use Carbon\CarbonImmutable;

/**
 * A story from another system. $status: published (keeps $publishedAt),
 * scheduled (publishes at $publishedAt) or draft. $html may carry the media
 * markers HtmlImport understands.
 */
final readonly class ImportedArticle
{
    /**
     * @param  list<int>  $authorIds
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $locale,
        public string $headline,
        public string $html,
        public string $status,
        public ?CarbonImmutable $publishedAt = null,
        public ?CarbonImmutable $modifiedAt = null,
        public ?string $slug = null,
        public ?string $standfirst = null,
        public array $authorIds = [],
        public ?int $categoryId = null,
        public array $tags = [],
        public ?int $leadMediaId = null,
        public ?int $createdBy = null,
    ) {}
}
