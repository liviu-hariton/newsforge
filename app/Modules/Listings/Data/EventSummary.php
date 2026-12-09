<?php

declare(strict_types=1);

namespace App\Modules\Listings\Data;

use Carbon\CarbonImmutable;

/** An event as the planning desk sees it. */
final readonly class EventSummary
{
    public function __construct(
        public int $id,
        public string $title,
        public ?CarbonImmutable $startsAt,
        public ?string $place,
        public string $url,
        public bool $isLive,
    ) {}
}
