<?php

declare(strict_types=1);

namespace App\Modules\Listings\Data;

use Carbon\CarbonImmutable;

/** A published listing's address, for sitemaps. */
final readonly class ListingLink
{
    /** @param list<string> $images absolute URLs */
    public function __construct(
        public string $url,
        public CarbonImmutable $modifiedAt,
        public array $images = [],
    ) {}
}
