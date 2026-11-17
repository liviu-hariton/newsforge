<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;

/**
 * What a payment driver needs to start a card payment. `reference` is ours,
 * unique per attempt; the provider echoes it back in its notification.
 */
final readonly class PaymentRequest
{
    public function __construct(
        public string $reference,
        /** The same reference as 15 digits, for banks that take only digits; echoed back like `reference`. */
        public string $merchantReference,
        public string $orderNumber,
        public Money $amount,
        public string $description,
        public string $email,
        public string $phone,
        public string $name,
        public string $locale,
        /** Where the buyer's browser comes back to. */
        public string $returnUrl,
        /** Where the provider sends its server-to-server notification. */
        public string $notifyUrl,
        /** Keep the card for later charges (a subscription, with the buyer's consent); only drivers that SupportsRecurring do. */
        public bool $saveCard = false,
    ) {}
}
