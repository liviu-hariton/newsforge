<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Models\Payment;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\WebhookHandler;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use App\Modules\Platform\Data\WebhookOutcome;

/** Payment notifications: verified by the driver, then recorded on their payment (once). */
final readonly class PaymentWebhooks implements WebhookHandler
{
    public function __construct(private Drivers $drivers, private RecordPaymentResult $record) {}

    public function handle(IncomingWebhook $webhook): WebhookOutcome
    {
        $result = $this->drivers->make(DriverFamily::Payment, $webhook->driver, PaymentDriver::class)->notification($webhook);

        if (! $result->signatureValid) {
            return WebhookOutcome::rejected('Signature did not check out.'.($result->reasonMessage !== null ? ' '.$result->reasonMessage : ''));
        }

        $payment = Payment::locate($webhook->driver, $result->reference, $result->providerReference);

        if (! $payment instanceof Payment) {
            return WebhookOutcome::rejected('No such payment.', $result->reference);
        }

        $payment = $this->record->handle($payment, $result);

        return WebhookOutcome::accepted($payment->reference, $payment->outcome->value);
    }

    public function acknowledgement(string $driver): ?string
    {
        return $this->drivers->make(DriverFamily::Payment, $driver, PaymentDriver::class)->acknowledgement();
    }
}
