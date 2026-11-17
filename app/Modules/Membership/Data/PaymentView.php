<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;
use Carbon\CarbonImmutable;

/** A card payment as pages and the admin show it. */
final readonly class PaymentView
{
    public function __construct(
        public string $reference,
        public string $driver,
        public Money $amount,
        public PaymentOutcome $outcome,
        public ?string $providerReference,
        public ?string $reasonMessage,
        public ?CarbonImmutable $paidAt,
        public CarbonImmutable $startedAt,
    ) {}
}
