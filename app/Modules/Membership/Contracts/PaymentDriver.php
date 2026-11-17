<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\RefundResult;
use App\Modules\Platform\Data\IncomingWebhook;
use Brick\Money\Money;

/**
 * A card payment processor (PLAN › Payments, couriers & invoicing). Built
 * with the shop's credentials (DriverConfig); amounts are integer minor
 * units, converted to the provider's format at the edge. Drivers log their
 * calls through IntegrationLog, with secrets redacted.
 */
interface PaymentDriver
{
    /** Registers the payment with the provider and says how the buyer gets to its page. */
    public function start(PaymentRequest $request): PaymentStart;

    /** Verifies and reads a server-to-server notification (IPN, webhook). */
    public function notification(IncomingWebhook $webhook): PaymentResult;

    /**
     * Reads the buyer's return to the shop, when the provider signs it;
     * null when only a status query can tell. `$reference` is empty when
     * the provider returns to a fixed address: the signed fields name the
     * payment then.
     *
     * @param  array<array-key, mixed>  $query
     */
    public function returned(string $reference, array $query): ?PaymentResult;

    /** Asks the provider where a payment stands (reconciliation). */
    public function status(string $reference, ?string $providerReference): PaymentResult;

    /** Refunds a captured payment, in full or in part. */
    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult;

    /** The exact body the provider expects back from a notification (null: an empty 200). */
    public function acknowledgement(): ?string;
}
