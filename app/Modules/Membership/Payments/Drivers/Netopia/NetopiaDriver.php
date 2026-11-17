<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\Netopia;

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
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * NETOPIA Payments v2, hosted card page (lifted from ELVPro and adapted).
 * `payment/card/start` without card data returns the paymentURL the buyer is
 * sent to (PCI SAQ A). NETOPIA's return is unsigned and its status and
 * refund endpoints are not public yet, so the IPN settles a payment: a JWT
 * (RS512) in `Verification-Token`, signed with NETOPIA's public key, whose
 * `sub` is the SHA-512 of the raw body, `aud` our POS signature. Verified
 * natively, no JWT library. Status 3 = paid, 5 = confirmed. Charges in RON.
 */
final readonly class NetopiaDriver implements ChecksConnection, PaymentDriver
{
    public const string KEY = 'netopia';

    /**
     * NETOPIA's global IPN-signing public key (RS512), from its official
     * plugins; the same for sandbox and live. A shop fills the field only to
     * override it, should NETOPIA rotate the key.
     */
    public const string PUBLIC_KEY = "-----BEGIN PUBLIC KEY-----\n"
        ."MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAy6pUDAFLVul4y499gz1P\n"
        ."gGSvTSc82U3/ih3e5FDUs/F0Jvfzc4cew8TrBDrw7Y+AYZS37D2i+Xi5nYpzQpu7\n"
        ."ryS4W+qvgAA1SEjiU1Sk2a4+A1HeH+vfZo0gDrIYTh2NSAQnDSDxk5T475ukSSwX\n"
        ."L9tYwO6CpdAv3BtpMT5YhyS3ipgPEnGIQKXjh8GMgLSmRFbgoCTRWlCvu7XOg94N\n"
        ."fS8l4it2qrEldU8VEdfPDfFLlxl3lUoLEmCncCjmF1wRVtk4cNu+WtWQ4mBgxpt0\n"
        ."tX2aJkqp4PV3o5kI4bqHq/MS7HVJ7yxtj/p8kawlVYipGsQj3ypgltQ3bnYV/LRq\n"
        ."8QIDAQAB\n"
        ."-----END PUBLIC KEY-----\n";

    private const string CURRENCY = 'RON';

    /** ISO-3166 numeric code for Romania, as NETOPIA wants it. */
    private const int COUNTRY_RO = 642;

    private const int STATUS_CANCELED = 0;

    private const int STATUS_NEW = 1;

    private const int STATUS_PAID = 3;

    private const int STATUS_CONFIRMED = 5;

    private const int STATUS_PENDING = 15;

    private const int TIMEOUT = 20;

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function start(PaymentRequest $request): PaymentStart
    {
        $amount = RonAmount::of($request->amount, 'NETOPIA');

        [$first, $last] = $this->split($request->name);
        $payload = [
            'config' => ['notifyUrl' => $request->notifyUrl, 'redirectUrl' => $request->returnUrl, 'language' => $request->locale === 'en' ? 'en' : 'ro'],
            'payment' => ['options' => ['installments' => 1, 'bonus' => 0]],
            'order' => [
                'posSignature' => $this->config->string('pos_signature'),
                'dateTime' => now()->toIso8601String(),
                'description' => $request->description,
                'orderID' => $request->reference,
                'amount' => (float) (string) $amount->getAmount(),
                'currency' => self::CURRENCY,
                'billing' => array_filter(['email' => $request->email, 'phone' => $request->phone, 'firstName' => $first, 'lastName' => $last, 'country' => self::COUNTRY_RO]),
            ],
        ];

        $began = hrtime(true);
        $response = Http::withHeaders(['Authorization' => $this->config->string('api_key')])->timeout(self::TIMEOUT)->acceptJson()
            ->post($this->endpoint('payment/card/start'), $payload);
        $json = is_array($response->json()) ? $response->json() : [];
        $this->log->record(DriverFamily::Payment, self::KEY, 'start', $request->reference, $payload, $json, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));

        $url = data_get($json, 'payment.paymentURL') ?? data_get($json, 'data.payment.paymentURL') ?? data_get($json, 'customerAction.url') ?? data_get($json, 'data.customerAction.url');
        $ntpId = data_get($json, 'payment.ntpID') ?? data_get($json, 'data.payment.ntpID');

        if ($response->failed() || ! is_string($url) || $url === '') {
            $message = data_get($json, 'error.message') ?? data_get($json, 'message');

            throw new RuntimeException('NETOPIA: '.(is_string($message) ? $message : 'HTTP '.$response->status()));
        }

        return new PaymentStart(redirectUrl: $url, providerReference: is_scalar($ntpId) ? (string) $ntpId : null);
    }

    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        $token = (string) $webhook->header('Verification-Token');

        if ($token === '' || $webhook->body === '' || ! $this->verified($token, $webhook->body)) {
            return PaymentResult::invalid('NETOPIA token did not verify.');
        }

        $body = json_decode($webhook->body, true);

        if (! is_array($body)) {
            return PaymentResult::invalid('NETOPIA sent no JSON.');
        }

        $status = is_numeric(data_get($body, 'payment.status')) ? (int) data_get($body, 'payment.status') : -1;
        $orderId = data_get($body, 'order.orderID');
        $ntpId = data_get($body, 'payment.ntpID');
        $amount = data_get($body, 'payment.amount');
        $message = data_get($body, 'error.message') ?? data_get($body, 'payment.message');
        $paid = in_array($status, [self::STATUS_PAID, self::STATUS_CONFIRMED], true);

        return new PaymentResult(
            signatureValid: true,
            reference: is_scalar($orderId) && (string) $orderId !== '' ? (string) $orderId : null,
            outcome: match (true) {
                $paid => PaymentOutcome::Paid,
                $status === self::STATUS_NEW, $status === self::STATUS_PENDING => PaymentOutcome::Awaiting,
                $status === self::STATUS_CANCELED => PaymentOutcome::Cancelled,
                $status < 0 => PaymentOutcome::Unverifiable,
                default => PaymentOutcome::Declined,
            },
            providerReference: is_scalar($ntpId) && (string) $ntpId !== '' ? (string) $ntpId : null,
            amount: is_numeric($amount) ? Money::of((string) $amount, self::CURRENCY) : null,
            reasonCode: $status >= 0 ? (string) $status : null,
            reasonMessage: is_string($message) && $message !== '' ? $message : null,
        );
    }

    public function returned(string $reference, array $query): ?PaymentResult
    {
        return null;
    }

    /** NETOPIA's status endpoint is not public yet: the IPN is what settles a payment. */
    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        return new PaymentResult(true, $reference, PaymentOutcome::Awaiting, $providerReference);
    }

    /** NETOPIA's card refund endpoint is not public yet: refund from the NETOPIA admin. */
    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        return RefundResult::unsupported();
    }

    public function acknowledgement(): string
    {
        return '{"errorType":0,"errorCode":0,"errorMessage":""}';
    }

    public function checkConnection(): CheckReport
    {
        $complete = $this->config->string('api_key') !== '' && $this->config->string('pos_signature') !== '' && $this->config->string('base_url') !== '';
        $key = openssl_pkey_get_public($this->publicKey()) !== false;

        return new CheckReport([
            new CheckStep('credentials', $complete ? CheckStep::PASSED : CheckStep::FAILED),
            new CheckStep('public_key', $key ? CheckStep::PASSED : CheckStep::FAILED),
            new CheckStep('ipn', CheckStep::WARNING, route('webhooks', ['family' => 'payment', 'driver' => self::KEY])),
        ], 'membership.netopia.steps');
    }

    /**
     * The notification JWT: RS* signature by NETOPIA's key, issuer, audience
     * (our POS signature), expiry, and `sub` = SHA-512 of the exact raw body,
     * so the token cannot be paired with another payload.
     */
    private function verified(string $jwt, string $body): bool
    {
        $parts = explode('.', $jwt);

        if (count($parts) !== 3) {
            return false;
        }

        [$head64, $claims64, $signature64] = $parts;
        $header = json_decode($this->decode($head64), true);
        $claims = json_decode($this->decode($claims64), true);

        if (! is_array($header) || ! is_array($claims) || ($header['typ'] ?? '') !== 'JWT') {
            return false;
        }

        $algorithm = match ($header['alg'] ?? 'RS512') {
            'RS256' => OPENSSL_ALGO_SHA256,
            'RS384' => OPENSSL_ALGO_SHA384,
            'RS512' => OPENSSL_ALGO_SHA512,
            default => null,
        };
        $key = openssl_pkey_get_public($this->publicKey());

        if ($algorithm === null || $key === false || openssl_verify($head64.'.'.$claims64, $this->decode($signature64), $key, $algorithm) !== 1) {
            return false;
        }

        $audience = $claims['aud'] ?? null;
        $audience = is_array($audience) ? ($audience[0] ?? null) : $audience;

        if (($claims['iss'] ?? '') !== 'NETOPIA Payments' || $audience !== $this->config->string('pos_signature')) {
            return false;
        }

        if (is_numeric($claims['exp'] ?? null)) {
            $expires = (float) $claims['exp'];

            // Seconds or milliseconds; five minutes of clock skew allowed.
            if (($expires > 1_000_000_000_000 ? $expires / 1000 : $expires) < time() - 300) {
                return false;
            }
        }

        return hash_equals(base64_encode(hash('sha512', $body, true)), is_string($claims['sub'] ?? null) ? $claims['sub'] : '');
    }

    private function publicKey(): string
    {
        $override = $this->config->string('public_key');

        return trim($override) !== '' ? $override : self::PUBLIC_KEY;
    }

    private function endpoint(string $path): string
    {
        return rtrim($this->config->string('base_url'), '/').'/'.ltrim($path, '/');
    }

    private function decode(string $value): string
    {
        try {
            return (string) base64_decode(strtr(str_pad($value, (int) (ceil(strlen($value) / 4) * 4), '=', STR_PAD_RIGHT), '-_', '+/'), true);
        } catch (Throwable) {
            return '';
        }
    }

    /** @return array{0: string, 1: string} */
    private function split(string $name): array
    {
        $parts = explode(' ', trim($name), 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }
}
