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
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\IncomingWebhook;
use Brick\Money\Money;

/**
 * A scriptable processor for tests: it records what it was asked and
 * answers what the test set. Never registered outside tests.
 */
final class FakePaymentDriver implements PaymentDriver, SupportsRecurring
{
    public const string KEY = 'fake';

    /** @var list<PaymentRequest> */
    public static array $started = [];

    /** What status() and returned() answer. */
    public static PaymentOutcome $outcome = PaymentOutcome::Awaiting;

    public static ?Money $paid = null;

    /** The card a paid status() answer carries (a payment that asked to save it). */
    public static ?CardToken $card = null;

    /** What charge() answers, and what it was asked. */
    public static PaymentOutcome $chargeOutcome = PaymentOutcome::Paid;

    /** @var list<array{request: PaymentRequest, card: CardToken}> */
    public static array $charges = [];

    public function __construct(public readonly DriverConfig $config) {}

    public static function reset(): void
    {
        self::$started = [];
        self::$outcome = PaymentOutcome::Awaiting;
        self::$paid = null;
        self::$card = null;
        self::$chargeOutcome = PaymentOutcome::Paid;
        self::$charges = [];
    }

    public function charge(PaymentRequest $request, CardToken $card): PaymentResult
    {
        self::$charges[] = ['request' => $request, 'card' => $card];

        return new PaymentResult(true, $request->reference, self::$chargeOutcome, 'FAKE-CHARGE-'.count(self::$charges), $request->amount,
            reasonCode: self::$chargeOutcome === PaymentOutcome::Declined ? 'card_declined' : null,
            reasonMessage: self::$chargeOutcome === PaymentOutcome::Declined ? 'Fonduri insuficiente.' : null);
    }

    public function start(PaymentRequest $request): PaymentStart
    {
        self::$started[] = $request;

        return new PaymentStart(redirectUrl: 'https://pay.example.test/'.$request->reference, providerReference: 'FAKE-'.$request->reference);
    }

    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        $fields = $webhook->fields();

        if (($fields['secret'] ?? null) !== 'fake-signature') {
            return PaymentResult::invalid();
        }

        return new PaymentResult(true, is_string($fields['reference'] ?? null) ? $fields['reference'] : null, PaymentOutcome::tryFrom(is_string($fields['outcome'] ?? null) ? $fields['outcome'] : '') ?? PaymentOutcome::Unverifiable, amount: self::$paid);
    }

    public function returned(string $reference, array $query): ?PaymentResult
    {
        return null;
    }

    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        return new PaymentResult(true, $reference, self::$outcome, $providerReference, self::$paid, card: self::$outcome === PaymentOutcome::Paid ? self::$card : null);
    }

    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        return RefundResult::executed('FAKE-REFUND');
    }

    public function acknowledgement(): string
    {
        return 'OK';
    }
}
