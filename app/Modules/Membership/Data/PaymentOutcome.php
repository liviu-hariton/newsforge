<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/**
 * One vocabulary for what a processor said about a payment. Each driver maps
 * its provider's codes onto it; the provider's own code and words travel
 * alongside (PaymentResult) so nothing is lost.
 */
enum PaymentOutcome: string
{
    /** Money captured. */
    case Paid = 'paid';
    /** Started, not resolved yet (3-D Secure in flight, the buyer still on the payment page). */
    case Awaiting = 'awaiting';
    /** The bank or processor refused it. */
    case Declined = 'declined';
    /** Abandoned by the buyer, reversed or refunded. */
    case Cancelled = 'cancelled';
    /** The processor knows no such payment. */
    case NotFound = 'not_found';
    /** We could not tell: a bad signature, an unreachable processor. */
    case Unverifiable = 'unverifiable';

    public function label(): string
    {
        $label = __('membership.payment.outcome.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** It can still change: worth asking the processor again. */
    public function isOpen(): bool
    {
        return $this === self::Awaiting || $this === self::Unverifiable;
    }

    /** The buyer may try again with a new payment. */
    public function canRetry(): bool
    {
        return in_array($this, [self::Declined, self::Cancelled, self::NotFound], true);
    }
}
