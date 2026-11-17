<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;

/** What a module asks to be paid: a membership, a donation, a paid listing. */
final readonly class PaymentOrder
{
    public function __construct(
        /** membership, donation, listing: who is told when it is paid (PaymentSettled). */
        public string $payableType,
        public int $payableId,
        public Money $amount,
        /** Shown by the processor, e.g. "Membership, monthly". */
        public string $description,
        public string $email,
        public string $name,
        public string $locale,
        /** Our page the reader lands on once the payment is settled. */
        public string $returnTo,
        public ?int $readerId = null,
        /** The reader agreed to keep the card for renewals (only processors that SupportsRecurring do). */
        public bool $saveCard = false,
    ) {}
}
