<?php

declare(strict_types=1);

namespace App\Modules\Listings\Data;

/** What a plan gives a listing, as it was when the author chose it. */
final readonly class PlanTerms
{
    public function __construct(
        public ?int $planId,
        /** Days it stays up; null for an event, which ends on its own. */
        public ?int $days,
        public int $photos,
        /** Days at the top of its list; 0 for none. */
        public int $featuredDays,
    ) {}
}
