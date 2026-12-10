<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Contracts\SupportsRecurring;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\PaymentView;
use App\Modules\Membership\Data\SavedCard;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Models\PaymentCard;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Adapted from SyncSHOP's DatabasePayments: anything payable instead of shop orders. */
final readonly class DatabasePayments implements Payments
{
    public function __construct(private Drivers $drivers, private RecordPaymentResult $record) {}

    public function available(): bool
    {
        return $this->drivers->default(DriverFamily::Payment) instanceof DriverDefinition;
    }

    public function recurringAvailable(): bool
    {
        $definition = $this->drivers->default(DriverFamily::Payment);

        return $definition instanceof DriverDefinition && $this->drivers->make(DriverFamily::Payment, $definition->key, PaymentDriver::class) instanceof SupportsRecurring;
    }

    public function start(PaymentOrder $order): PaymentStart
    {
        $definition = $this->drivers->default(DriverFamily::Payment) ?? throw new RuntimeException('No payment processor is switched on.');
        $payment = $this->create($order, $definition->key);

        try {
            $driver = $this->driver($payment);
            $start = $driver->start($this->request($payment, $order, route('payments.return', ['reference' => $payment->reference]), $order->saveCard && $driver instanceof SupportsRecurring));
        } catch (Throwable $failed) {
            // The processor would not start it: the attempt is over, and the reader may try again.
            $payment->update(['outcome' => PaymentOutcome::Cancelled, 'reason_message' => mb_substr($failed->getMessage(), 0, 500)]);

            throw new RuntimeException($failed->getMessage(), 0, $failed);
        }

        if ($start->providerReference !== null) {
            $payment->update(['provider_reference' => $start->providerReference]);
        }

        return $start;
    }

    /** @param array<array-key, mixed> $query */
    public function returned(string $reference, array $query): ?PaymentView
    {
        $payment = Payment::query()->where('reference', $reference)->first();

        if (! $payment instanceof Payment) {
            return null;
        }

        if ($payment->outcome->isOpen()) {
            $driver = $this->driver($payment);
            $result = $driver->returned($reference, $query);

            // A return the processor does not sign proves nothing: ask the processor.
            if (! $result instanceof PaymentResult || ! $result->signatureValid) {
                $result = $driver->status($reference, $payment->provider_reference);
            }

            if ($result->signatureValid && $payment->isKnownAs($result->reference)) {
                $payment = $this->record->handle($payment, $result);
            }
        }

        return $payment->toView();
    }

    /** @param array<array-key, mixed> $fields */
    public function returnedFrom(string $driver, array $fields): ?string
    {
        if (! $this->drivers->definition(DriverFamily::Payment, $driver) instanceof DriverDefinition) {
            return null;
        }

        // A fixed return address: only the fields the bank signed say which payment it is.
        $result = $this->drivers->make(DriverFamily::Payment, $driver, PaymentDriver::class)->returned('', $fields);

        if (! $result instanceof PaymentResult || ! $result->signatureValid) {
            return null;
        }

        $payment = Payment::locate($driver, $result->reference, $result->providerReference);

        if (! $payment instanceof Payment) {
            return null;
        }

        if ($payment->outcome->isOpen()) {
            $this->record->handle($payment, $result);
        }

        return $payment->reference;
    }

    public function find(string $reference): ?PaymentView
    {
        return Payment::query()->where('reference', $reference)->first()?->toView();
    }

    public function returnTo(string $reference): ?string
    {
        $to = Payment::query()->where('reference', $reference)->value('return_to');

        return is_string($to) ? $to : null;
    }

    public function chargeCard(PaymentOrder $order, int $cardId): PaymentView
    {
        // A reader's own card; or, for a gift without an account, the card a payment for that same gift kept.
        $card = $order->readerId !== null
            ? PaymentCard::query()->whereKey($cardId)->where('reader_id', $order->readerId)->first()
            : PaymentCard::query()->whereKey($cardId)->whereNull('reader_id')
                ->whereIn('payment_id', Payment::query()->select('id')->where('payable_type', $order->payableType)->where('payable_id', $order->payableId))->first();
        $payment = $this->create($order, $card->driver ?? 'none');
        $driver = $card instanceof PaymentCard && $this->drivers->isEnabled(DriverFamily::Payment, $card->driver)
            ? $this->drivers->make(DriverFamily::Payment, $card->driver, PaymentDriver::class)
            : null;

        if (! $card instanceof PaymentCard || ! $driver instanceof SupportsRecurring) {
            $payment->update(['outcome' => PaymentOutcome::Cancelled, 'reason_code' => 'no_recurring', 'reason_message' => (string) __('membership.payment.no_recurring')]);

            return $payment->toView();
        }

        try {
            $result = $driver->charge($this->request($payment, $order, $order->returnTo), $card->toToken());
        } catch (Throwable $failed) {
            $payment->update(['outcome' => PaymentOutcome::Declined, 'reason_code' => 'error', 'reason_message' => mb_substr($failed->getMessage(), 0, 500)]);

            return $payment->toView();
        }

        if ($result->signatureValid && $payment->isKnownAs($result->reference)) {
            $payment = $this->record->handle($payment, $result);
        }

        return $payment->toView();
    }

    public function cardSavedBy(int $paymentId): ?SavedCard
    {
        return PaymentCard::query()->where('payment_id', $paymentId)->latest('id')->first()?->toView();
    }

    public function cards(int $readerId): array
    {
        return array_values(PaymentCard::query()->where('reader_id', $readerId)->latest('id')->get()->map(static fn (PaymentCard $card): SavedCard => $card->toView())->all());
    }

    public function paidBy(int $readerId, int $limit = 24): array
    {
        return array_values(Payment::query()->where('reader_id', $readerId)->where('outcome', PaymentOutcome::Paid)->latest('paid_at')->limit($limit)->get()->map(static fn (Payment $payment): PaymentView => $payment->toView())->all());
    }

    public function forgetCard(int $readerId, int $cardId): void
    {
        PaymentCard::query()->where('reader_id', $readerId)->whereKey($cardId)->delete();
    }

    private function create(PaymentOrder $order, string $driver): Payment
    {
        return Payment::query()->create([
            'payable_type' => $order->payableType,
            'payable_id' => $order->payableId,
            'reader_id' => $order->readerId,
            'driver' => $driver,
            'reference' => (string) Str::uuid(),
            'amount' => $order->amount->getMinorAmount()->toInt(),
            'currency' => $order->amount->getCurrency()->getCurrencyCode(),
            'outcome' => PaymentOutcome::Awaiting,
            'return_to' => $order->returnTo,
            'save_card' => $order->saveCard,
        ]);
    }

    private function request(Payment $payment, PaymentOrder $order, string $returnUrl, bool $saveCard = false): PaymentRequest
    {
        return new PaymentRequest(
            reference: $payment->reference,
            merchantReference: $payment->merchantReference(),
            orderNumber: $payment->merchantReference(),
            amount: $payment->money(),
            description: $order->description,
            email: $order->email,
            phone: '',
            name: $order->name,
            locale: $order->locale,
            returnUrl: $returnUrl,
            notifyUrl: route('webhooks', ['family' => DriverFamily::Payment->value, 'driver' => $payment->driver]),
            saveCard: $saveCard,
        );
    }

    private function driver(Payment $payment): PaymentDriver
    {
        return $this->drivers->make(DriverFamily::Payment, $payment->driver, PaymentDriver::class);
    }
}
