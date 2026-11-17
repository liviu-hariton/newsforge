<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\Bpc;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\RefundResult;
use App\Modules\Membership\Payments\Drivers\Support\RonAmount;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use Brick\Money\Money;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * ING WebPay and BT iPay, both on the BPC (SmartVista) `payment/rest`
 * platform (lifted from ELVPro and adapted); the driver key says which bank.
 * register.do gives the bank's card page; nothing the browser or a callback
 * brings is trusted: the order is read back with getOrderStatusExtended.do.
 * Refunds: reverse.do for the whole amount before settlement, refund.do
 * otherwise. Charges RON (currency 946). The REST address is the bank's,
 * issued at onboarding, and differs between test and production.
 */
final readonly class BpcDriver implements ChecksConnection, PaymentDriver
{
    public const string ING = 'ing';

    public const string BT = 'bt';

    private const string CURRENCY = '946';

    private const int TIMEOUT = 20;

    private const int DEPOSITED = 2;

    private const string ORDER_NOT_FOUND = '6';

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function start(PaymentRequest $request): PaymentStart
    {
        $ing = $this->config->key === self::ING;
        $amount = RonAmount::of($request->amount, $this->name());
        $params = array_filter([
            'orderNumber' => $ing ? null : $request->merchantReference,
            'amount' => (string) $amount->getMinorAmount()->toInt(),
            'currency' => self::CURRENCY,
            'returnUrl' => $request->returnUrl,
            'failUrl' => $ing ? null : $request->returnUrl,
            'description' => Str::limit($request->description, 99, ''),
            'language' => $request->locale === 'en' ? 'en' : 'ro',
            'email' => filter_var($request->email, FILTER_VALIDATE_EMAIL) !== false ? $request->email : null,
            'orderBundle' => '{}',
            'jsonParams' => $ing ? '{"FORCE_3DS2":true}' : null,
            'reconciliationId' => $ing ? Str::limit(str_replace('-', '', $request->reference), 20, '') : null,
        ], static fn (?string $value): bool => $value !== null && $value !== '');

        $json = $this->post('register.do', $params, $request->reference);
        $orderId = $json['orderId'] ?? null;
        $url = $json['formUrl'] ?? null;

        if (! is_string($orderId) || $orderId === '' || ! is_string($url) || $url === '') {
            throw new RuntimeException($this->name().': '.$this->error($json));
        }

        return new PaymentStart(redirectUrl: $url, providerReference: $orderId);
    }

    /** A callback names the bank's order; where it stands is asked of the bank. */
    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        $fields = [...$webhook->query, ...$webhook->fields()];
        $orderId = $fields['mdOrder'] ?? $fields['orderId'] ?? null;

        if (! is_string($orderId) || trim($orderId) === '') {
            return PaymentResult::invalid('The callback carried no order id.');
        }

        return $this->read(trim($orderId), null);
    }

    public function returned(string $reference, array $query): ?PaymentResult
    {
        return null;
    }

    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        return $providerReference === null ? new PaymentResult(true, $reference, PaymentOutcome::Awaiting) : $this->read($providerReference, $reference);
    }

    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        if ($providerReference === null) {
            return RefundResult::failed($this->name().': no bank order for '.$reference.'.');
        }

        try {
            $status = $this->post('getOrderStatusExtended.do', ['orderId' => $providerReference], $reference);
            $captured = is_numeric($status['amount'] ?? null) ? (int) $status['amount'] : 0;
            $minor = RonAmount::of($amount, $this->name())->getMinorAmount()->toInt();

            if (! $this->succeeded($status) || $captured <= 0) {
                return RefundResult::failed($this->name().': '.$this->error($status));
            }

            // The whole amount, not yet settled: a reversal, free and immediate.
            if ($minor >= $captured && $this->succeeded($this->post('reverse.do', ['orderId' => $providerReference], $reference))) {
                return RefundResult::executed($providerReference);
            }

            $refund = $this->post('refund.do', ['orderId' => $providerReference, 'amount' => (string) min($minor, $captured)], $reference);

            return $this->succeeded($refund) ? RefundResult::executed($providerReference) : RefundResult::failed($this->name().': '.$this->error($refund));
        } catch (RuntimeException $failed) {
            return RefundResult::failed($failed->getMessage());
        }
    }

    public function acknowledgement(): ?string
    {
        return null;
    }

    /** An order the bank cannot know: "not found" means the credentials were accepted. */
    public function checkConnection(): CheckReport
    {
        try {
            $json = $this->post('getOrderStatusExtended.do', ['orderId' => '00000000-0000-0000-0000-000000000000'], null);
            $passed = trim(is_scalar($json['errorCode'] ?? null) ? (string) $json['errorCode'] : '') === self::ORDER_NOT_FOUND;
            $detail = $passed ? null : $this->error($json);
        } catch (RuntimeException $failed) {
            [$passed, $detail] = [false, $failed->getMessage()];
        }

        return new CheckReport([
            new CheckStep('credentials', $passed ? CheckStep::PASSED : CheckStep::FAILED, $detail),
            new CheckStep('callback', CheckStep::WARNING, route('webhooks', ['family' => 'payment', 'driver' => $this->config->key])),
        ], 'membership.bpc.steps');
    }

    /** The bank's order, as the bank has it. */
    private function read(string $orderId, ?string $reference): PaymentResult
    {
        try {
            $json = $this->post('getOrderStatusExtended.do', ['orderId' => $orderId, 'language' => 'ro'], $reference);
        } catch (RuntimeException $failed) {
            return PaymentResult::invalid($failed->getMessage());
        }

        $code = trim(is_scalar($json['errorCode'] ?? null) ? (string) $json['errorCode'] : '0');

        if ($code === self::ORDER_NOT_FOUND) {
            return new PaymentResult(true, $reference, PaymentOutcome::NotFound, $orderId);
        }

        if (! $this->succeeded($json)) {
            return PaymentResult::invalid($this->name().': '.$this->error($json));
        }

        $status = is_numeric($json['orderStatus'] ?? null) ? (int) $json['orderStatus'] : -1;
        $action = $json['actionCode'] ?? null;
        $message = $json['actionCodeDescription'] ?? null;
        $amount = $json['amount'] ?? null;

        return new PaymentResult(
            true,
            $reference,
            match ($status) {
                self::DEPOSITED => PaymentOutcome::Paid,
                6 => PaymentOutcome::Declined,
                3, 4 => PaymentOutcome::Cancelled,
                0, 1, 5 => PaymentOutcome::Awaiting,
                default => PaymentOutcome::Unverifiable,
            },
            $orderId,
            is_numeric($amount) && ($json['currency'] ?? self::CURRENCY) === self::CURRENCY ? Money::ofMinor((int) $amount, 'RON') : null,
            is_scalar($action) && (string) $action !== '' ? (string) $action : null,
            $status !== self::DEPOSITED && is_string($message) && trim($message) !== '' ? $message : null,
        );
    }

    /**
     * One call, the API user and password in the form; logged without the password.
     *
     * @param  array<string, string>  $params
     * @return array<array-key, mixed>
     */
    private function post(string $method, array $params, ?string $reference): array
    {
        $endpoint = rtrim($this->config->string('base_url'), '/').'/'.$method;
        $began = hrtime(true);

        try {
            $response = Http::asForm()->acceptJson()->timeout(self::TIMEOUT)->post($endpoint, ['userName' => $this->config->string('username'), 'password' => $this->config->string('password'), ...$params]);
        } catch (Throwable) {
            $this->log->record(DriverFamily::Payment, $this->config->key, str_replace('.do', '', $method), $reference, $params, error: 'unreachable');

            throw new RuntimeException($this->name().': '.__('membership.bpc.unreachable'));
        }

        $json = $this->json($response);
        $this->log->record(DriverFamily::Payment, $this->config->key, str_replace('.do', '', $method), $reference, $params, $json, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));

        if ($response->failed()) {
            throw new RuntimeException($this->name().': HTTP '.$response->status());
        }

        return $json;
    }

    /** @return array<array-key, mixed> */
    private function json(Response $response): array
    {
        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /** @param array<array-key, mixed> $json */
    private function succeeded(array $json): bool
    {
        $code = trim(is_scalar($json['errorCode'] ?? null) ? (string) $json['errorCode'] : '0');

        return $code === '0' || $code === '';
    }

    /** @param array<array-key, mixed> $json */
    private function error(array $json): string
    {
        $message = $json['errorMessage'] ?? null;
        $code = $json['errorCode'] ?? null;

        return is_string($message) && $message !== '' ? $message : 'error '.(is_scalar($code) ? (string) $code : '?');
    }

    private function name(): string
    {
        return $this->config->key === self::ING ? 'ING WebPay' : 'BT iPay';
    }
}
