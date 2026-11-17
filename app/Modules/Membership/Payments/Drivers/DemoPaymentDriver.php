<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Contracts\SupportsRecurring;
use App\Modules\Membership\Data\CardToken;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\RefundResult;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\IncomingWebhook;
use Brick\Money\Money;
use Illuminate\Support\Facades\URL;

/**
 * A payment processor that moves no money: its page lets the buyer pay or
 * refuse, and it signs its answers like a real one (HMAC with the app key),
 * so the whole flow runs in the demo shop and in tests.
 */
final readonly class DemoPaymentDriver implements ChecksConnection, PaymentDriver, SupportsRecurring
{
    public const string KEY = 'demo';

    public function start(PaymentRequest $request): PaymentStart
    {
        return new PaymentStart(
            redirectUrl: URL::temporarySignedRoute('payments.demo', now()->addHours(2), ['reference' => $request->reference, 'return' => $request->returnUrl]),
            providerReference: 'DEMO-'.strtoupper(substr(hash('sha256', $request->reference), 0, 12)),
        );
    }

    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        $fields = $webhook->fields();

        return $this->verify(is_string($fields['reference'] ?? null) ? $fields['reference'] : '', is_string($fields['outcome'] ?? null) ? $fields['outcome'] : '', is_string($fields['signature'] ?? null) ? $fields['signature'] : '');
    }

    public function returned(string $reference, array $query): ?PaymentResult
    {
        if (! isset($query['demo_outcome'], $query['demo_signature'])) {
            return null;
        }

        return $this->verify($reference, is_string($query['demo_outcome']) ? $query['demo_outcome'] : '', is_string($query['demo_signature']) ? $query['demo_signature'] : '');
    }

    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        return new PaymentResult(true, $reference, PaymentOutcome::Awaiting, $providerReference);
    }

    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        return RefundResult::executed('DEMO-REFUND-'.strtoupper(substr(hash('sha256', $reference.$amount), 0, 8)));
    }

    public function acknowledgement(): ?string
    {
        return null;
    }

    public function checkConnection(): CheckReport
    {
        return new CheckReport([new CheckStep('credentials', CheckStep::PASSED)], 'membership.payment.demo_steps');
    }

    /** The signature the demo processor puts on its answers. */
    public static function sign(string $reference, string $outcome): string
    {
        return hash_hmac('sha256', $reference.'|'.$outcome, config()->string('app.key'));
    }

    /** A renewal on the demo card: always paid, nothing moves. */
    public function charge(PaymentRequest $request, CardToken $card): PaymentResult
    {
        return new PaymentResult(true, $request->reference, PaymentOutcome::Paid, 'DEMO-'.strtoupper(substr(hash('sha256', $request->reference), 0, 12)), $request->amount);
    }

    private function verify(string $reference, string $outcome, string $signature): PaymentResult
    {
        $result = PaymentOutcome::tryFrom($outcome);

        if ($reference === '' || ! $result instanceof PaymentOutcome || ! hash_equals(self::sign($reference, $outcome), $signature)) {
            return PaymentResult::invalid('Bad demo signature.');
        }

        $declined = __('membership.payment.demo_declined');

        return new PaymentResult(true, $reference, $result, 'DEMO-'.strtoupper(substr(hash('sha256', $reference), 0, 12)), reasonMessage: $result === PaymentOutcome::Declined && is_string($declined) ? $declined : null,
            // A demo card, kept only when the order asked to save it (the shop decides).
            card: $result === PaymentOutcome::Paid ? $this->card() : null);
    }

    private function card(): CardToken
    {
        return new CardToken('demo-card', null, 'demo', '4242', 12, (int) now()->addYears(3)->format('Y'));
    }
}
