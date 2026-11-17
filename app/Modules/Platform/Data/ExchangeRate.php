<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;

/**
 * A reference rate: one unit of `currency` is worth `rate` RON on `date`.
 * RON itself comes back as rate 1 with source "base".
 */
final readonly class ExchangeRate
{
    public function __construct(
        public string $currency,
        public BigDecimal $rate,
        public CarbonImmutable $date,
        public string $source,
    ) {}
}
