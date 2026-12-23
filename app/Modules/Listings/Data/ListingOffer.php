<?php

declare(strict_types=1);

namespace App\Modules\Listings\Data;

use Brick\Money\Money;

/** A plan as one author can take it now: at their price, with its terms. */
final readonly class ListingOffer
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public Money $price,
        /** What it costs without a membership, when that is more. */
        public ?Money $regularPrice,
        public PlanTerms $terms,
        /** Listings one person may have on it at once; null for no limit. */
        public ?int $maxActive,
        public bool $suggested,
        /** The author already has as many listings on it as it allows. */
        public bool $full,
    ) {}

    public function isPaid(): bool
    {
        return $this->price->isPositive();
    }
}
