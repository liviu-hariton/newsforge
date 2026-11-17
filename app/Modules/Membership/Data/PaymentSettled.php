<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;

/** A payment came in, once: the module that asked for it acts on it. */
final readonly class PaymentSettled
{
    public function __construct(
        public int $paymentId,
        public string $payableType,
        public int $payableId,
        public ?int $readerId,
        public string $driver,
        public Money $amount,
    ) {}
}
