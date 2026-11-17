<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/**
 * How the buyer gets to the payment page: a URL to redirect to, or a
 * self-submitting HTML form (hosted-form processors). `providerReference`
 * is the provider's session or transaction id, when it gives one now.
 */
final readonly class PaymentStart
{
    public function __construct(
        public ?string $redirectUrl = null,
        public ?string $html = null,
        public ?string $providerReference = null,
    ) {}
}
