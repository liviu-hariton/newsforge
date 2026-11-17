<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Carbon\CarbonImmutable;

/** A saved card as the shop shows it: brand, last four digits and expiry. */
final readonly class SavedCard
{
    public function __construct(
        public int $id,
        public string $driver,
        public ?string $brand,
        public ?string $last4,
        public ?int $expMonth,
        public ?int $expYear,
    ) {}

    /** "Visa ···· 4242". */
    public function label(): string
    {
        return trim(ucfirst($this->brand ?? 'card').($this->last4 !== null ? ' ···· '.$this->last4 : ''));
    }

    /** Expires before the given moment (end of its expiry month). */
    public function expiresBefore(CarbonImmutable $moment): bool
    {
        return $this->expMonth !== null && $this->expYear !== null && CarbonImmutable::create($this->expYear, $this->expMonth, 1)?->endOfMonth()->lessThan($moment) === true;
    }
}
