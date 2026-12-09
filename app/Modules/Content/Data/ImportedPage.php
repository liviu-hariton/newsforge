<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use Carbon\CarbonImmutable;

/** A standing page from another system, in one edition. */
final readonly class ImportedPage
{
    public function __construct(
        public string $locale,
        public string $title,
        public string $html,
        public bool $published,
        public ?CarbonImmutable $publishedAt = null,
        public ?string $slug = null,
        public ?int $createdBy = null,
    ) {}
}
