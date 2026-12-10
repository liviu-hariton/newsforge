<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments;

use App\Modules\Membership\Data\CardToken;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Models\PaymentCard;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverFamily;
use Brick\Money\Money;
use Illuminate\Support\Facades\DB;

/**
 * Records a verified processor answer on its payment, once (from SyncSHOP):
 * a settled payment is not changed by a late or repeated notification; a
 * paid amount that is not what was asked is not taken as paid; answers from
 * a demo driver that is switched off are ignored. A payment that came in
 * fires PaymentSettled and, with the reader's yes, keeps the card.
 */
final readonly class RecordPaymentResult
{
    public function __construct(private Drivers $drivers) {}

    public function handle(Payment $payment, PaymentResult $result): Payment
    {
        // A demo processor's answers count only while it is switched on: it moves no money.
        if ($this->drivers->definition(DriverFamily::Payment, $payment->driver)?->demo === true && ! $this->drivers->isEnabled(DriverFamily::Payment, $payment->driver)) {
            return $payment;
        }

        $paid = DB::transaction(static function () use ($payment, $result): bool {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->outcome->isOpen() || $result->outcome === PaymentOutcome::Unverifiable) {
                return false;
            }

            $outcome = $result->outcome;
            $reason = $result->reasonMessage;

            if ($outcome === PaymentOutcome::Paid && $result->amount instanceof Money && $result->amount->getCurrency()->getCurrencyCode() === $locked->currency && ! $result->amount->isEqualTo($locked->money())) {
                $outcome = PaymentOutcome::Unverifiable;
                $reason = (string) __('membership.payment.amount_mismatch', ['paid' => (string) $result->amount->getAmount(), 'asked' => (string) $locked->money()->getAmount()]);
            }

            $locked->update([
                'outcome' => $outcome,
                'provider_reference' => $result->providerReference ?? $locked->provider_reference,
                'reason_code' => $result->reasonCode,
                'reason_message' => $reason,
                'paid_at' => $outcome === PaymentOutcome::Paid ? now() : null,
                'fee' => $outcome === PaymentOutcome::Paid && $result->fee instanceof Money && $result->fee->getCurrency()->getCurrencyCode() === $locked->currency ? $result->fee->getMinorAmount()->toInt() : null,
            ]);

            return $outcome === PaymentOutcome::Paid;
        });

        if ($paid) {
            $settled = $payment->refresh();
            $this->keepCard($settled, $result);
            event(new PaymentSettled($settled->id, $settled->payable_type, $settled->payable_id, $settled->reader_id, $settled->driver, $settled->money()));
        }

        return $payment->refresh();
    }

    /**
     * The payer said yes to renewals: the card the processor kept is saved,
     * encrypted; without a reader for a monthly gift given without an account.
     */
    private function keepCard(Payment $payment, PaymentResult $result): void
    {
        if (! $result->card instanceof CardToken || ! $payment->save_card) {
            return;
        }

        PaymentCard::query()->create([
            'reader_id' => $payment->reader_id,
            'driver' => $payment->driver,
            'token' => $result->card->token,
            'provider_customer' => $result->card->customer,
            'brand' => $result->card->brand,
            'last4' => $result->card->last4,
            'exp_month' => $result->card->expMonth,
            'exp_year' => $result->card->expYear,
            'payment_id' => $payment->id,
        ]);
    }
}
