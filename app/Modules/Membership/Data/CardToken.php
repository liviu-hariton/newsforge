<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** A card the processor kept for later charges: its token (and customer, for Stripe), never the number. */
final readonly class CardToken
{
    public function __construct(
        public string $token,
        public ?string $customer = null,
        public ?string $brand = null,
        public ?string $last4 = null,
        public ?int $expMonth = null,
        public ?int $expYear = null,
    ) {}
}
