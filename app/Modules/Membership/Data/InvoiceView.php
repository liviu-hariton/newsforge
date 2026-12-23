<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;
use Carbon\CarbonImmutable;

/** An issued invoice, as another module lists it. */
final readonly class InvoiceView
{
    public function __construct(
        public int $id,
        /** Series and number. */
        public string $label,
        public Money $amount,
        public ?CarbonImmutable $issuedOn,
    ) {}
}
