<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Data;

use Brick\Money\Money;
use Carbon\CarbonImmutable;

/** What the structured data builder needs about an event listing. Only real values. */
final readonly class EventMarkup
{
    /**
     * @param  list<string>  $images  absolute URLs
     * @param  list<array{name: string, url: string|null}>  $trail  breadcrumbs, root first
     */
    public function __construct(
        public string $name,
        public string $url,
        public string $description,
        public CarbonImmutable $start,
        public ?CarbonImmutable $end,
        public bool $allDay,
        public bool $online,
        public ?string $onlineUrl,
        public ?string $venue,
        public ?PostalAddress $address,
        public ?float $latitude,
        public ?float $longitude,
        public ?string $organiser,
        public ?string $organiserUrl,
        /** null: not said; zero: free. */
        public ?Money $price,
        public ?string $ticketUrl,
        public array $images = [],
        public array $trail = [],
        /** A weekly or monthly event: its frequency (ISO 8601, P1W or P1M) and last day. */
        public ?string $repeatFrequency = null,
        public ?CarbonImmutable $repeatUntil = null,
        public bool $ended = false,
    ) {}
}
