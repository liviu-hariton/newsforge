<?php

declare(strict_types=1);

namespace App\Modules\Trust\Data;

final readonly class FundingEntry
{
    public function __construct(
        public ?string $payer,
        /** Minor units. */
        public int $amount,
        public string $currency,
    ) {}
}
