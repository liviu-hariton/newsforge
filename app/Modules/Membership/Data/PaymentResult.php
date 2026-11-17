<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;

/**
 * A processor's answer about a payment, verified by the driver: from a
 * notification, a browser return or a status query. Never act on one whose
 * signature did not check out.
 */
final readonly class PaymentResult
{
    public function __construct(
        public bool $signatureValid,
        /** Our reference (PaymentRequest::$reference). */
        public ?string $reference,
        public PaymentOutcome $outcome,
        public ?string $providerReference = null,
        /** What the processor says was paid, to compare with what was asked. */
        public ?Money $amount = null,
        public ?string $reasonCode = null,
        public ?string $reasonMessage = null,
        /** The processor's fee, when its answer carries one (otherwise the shop's rate card is used). */
        public ?Money $fee = null,
        /** The card the processor kept, when the payment asked to save it. */
        public ?CardToken $card = null,
    ) {}

    public static function invalid(?string $message = null): self
    {
        return new self(false, null, PaymentOutcome::Unverifiable, reasonMessage: $message);
    }
}
