<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\LibraPay;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\RefundResult;
use App\Modules\Membership\Payments\Drivers\Support\GatewaySignature as Signature;
use App\Modules\Membership\Payments\Drivers\Support\HostedForm;
use App\Modules\Membership\Payments\Drivers\Support\RonAmount;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use Brick\Money\Money;
use Illuminate\Support\Str;

/**
 * LibraPay, Libra Internet Bank's card gateway (lifted from ELVPro and
 * adapted): a hosted form, signed with an HMAC-SHA1 over length-prefixed
 * fields with the hex key the bank issues; its answer is signed the same way
 * and comes to the notification address set at the bank (acknowledged with
 * "1") and with the buyer to BACKREF. ORDER is the numeric reference (6 to
 * 18 digits). No refund API: refunds from the LibraPay console. Charges RON.
 */
final readonly class LibraPayDriver implements ChecksConnection, PaymentDriver
{
    public const string KEY = 'librapay';

    private const string ENDPOINT_LIVE = 'https://secure.librapay.ro/pay_auth.php';

    private const string ENDPOINT_SANDBOX = 'https://merchant.librapay.ro/pay_auth.php';

    private const string ALGORITHM = 'sha1';

    /** Sale (authorise and capture). */
    private const string TRTYPE = '0';

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function start(PaymentRequest $request): PaymentStart
    {
        $amount = RonAmount::decimal(RonAmount::of($request->amount, 'LibraPay'));
        $description = Str::limit($request->description, 50, '');
        $timestamp = gmdate('YmdHis');
        $nonce = bin2hex(random_bytes(16));
        $backref = $this->backref();
        $data = Signature::compose([
            [Signature::PREFIXED, $amount],
            [Signature::PREFIXED, 'RON'],
            [Signature::PREFIXED, $request->merchantReference],
            [Signature::PREFIXED, $description],
            [Signature::PREFIXED, $this->config->string('merchant_name')],
            [Signature::PREFIXED, $this->config->string('merchant_url')],
            [Signature::PREFIXED, $this->config->string('merchant')],
            [Signature::PREFIXED, $this->config->string('terminal')],
            [Signature::PREFIXED, $this->config->string('email')],
            [Signature::PREFIXED, self::TRTYPE],
            // Country and merchant GMT: fixed markers in LibraPay's sample.
            [Signature::RAW, '-'],
            [Signature::RAW, '-'],
            [Signature::PREFIXED, $timestamp],
            [Signature::PREFIXED, $nonce],
            [Signature::PREFIXED, $backref],
        ]);
        $fields = [
            'AMOUNT' => $amount,
            'CURRENCY' => 'RON',
            'ORDER' => $request->merchantReference,
            'DESC' => $description,
            'TERMINAL' => $this->config->string('terminal'),
            'TIMESTAMP' => $timestamp,
            'NONCE' => $nonce,
            'BACKREF' => $backref,
            'DATA_CUSTOM' => $this->custom($request, $amount),
            'STRING' => $data,
            'P_SIGN' => Signature::sign($data, $this->config->string('key'), self::ALGORITHM),
        ];

        $this->log->record(DriverFamily::Payment, self::KEY, 'start', $request->reference, array_diff_key($fields, ['DATA_CUSTOM' => true]));

        return new PaymentStart(html: HostedForm::html($this->config->sandbox ? self::ENDPOINT_SANDBOX : self::ENDPOINT_LIVE, $fields));
    }

    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        return $this->verify($webhook->fields());
    }

    public function returned(string $reference, array $query): PaymentResult
    {
        return $this->verify($query);
    }

    /** No status API: the signed answer is what settles a payment. */
    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        return new PaymentResult(true, $reference, PaymentOutcome::Awaiting, $providerReference);
    }

    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        return RefundResult::unsupported();
    }

    public function acknowledgement(): string
    {
        return '1';
    }

    public function checkConnection(): CheckReport
    {
        $key = $this->config->string('key');
        $complete = $this->config->string('merchant') !== '' && $this->config->string('terminal') !== '' && ctype_xdigit($key) && strlen($key) % 2 === 0;

        return new CheckReport([
            new CheckStep('credentials', $complete ? CheckStep::PASSED : CheckStep::FAILED, $this->config->sandbox ? 'sandbox' : 'live'),
            new CheckStep('ipn', CheckStep::WARNING, route('webhooks', ['family' => 'payment', 'driver' => self::KEY])),
        ], 'membership.librapay.steps');
    }

    /** @param array<array-key, mixed> $fields */
    private function verify(array $fields): PaymentResult
    {
        $get = static fn (string $name): string => is_scalar($fields[$name] ?? null) ? trim((string) $fields[$name]) : '';

        if ($this->config->string('key') === '' || $get('P_SIGN') === '') {
            return PaymentResult::invalid('LibraPay answer is not signed.');
        }

        $data = Signature::compose([
            ...array_map(static fn (string $name): array => [Signature::PREFIXED, $get($name)], ['TERMINAL', 'TRTYPE', 'ORDER', 'AMOUNT', 'CURRENCY', 'DESC', 'ACTION', 'RC', 'MESSAGE']),
            ...array_map(static fn (string $name): array => [Signature::OPTIONAL, $get($name)], ['RRN', 'INT_REF', 'APPROVAL']),
            ...array_map(static fn (string $name): array => [Signature::PREFIXED, $get($name)], ['TIMESTAMP', 'NONCE']),
        ]);

        if (! Signature::matches(Signature::sign($data, $this->config->string('key'), self::ALGORITHM), $get('P_SIGN')) || $get('TERMINAL') !== $this->config->string('terminal')) {
            return PaymentResult::invalid('LibraPay signature did not verify.');
        }

        $paid = $get('RC') === '00';

        return new PaymentResult(
            true,
            $get('ORDER') !== '' ? $get('ORDER') : null,
            $paid ? PaymentOutcome::Paid : PaymentOutcome::Declined,
            $get('INT_REF') !== '' ? $get('INT_REF') : null,
            is_numeric($get('AMOUNT')) && $get('CURRENCY') !== '' ? Money::of($get('AMOUNT'), $get('CURRENCY')) : null,
            $get('RC') !== '' ? $get('RC') : null,
            $paid || $get('MESSAGE') === '' ? null : $get('MESSAGE'),
        );
    }

    /** The reader comes back to the newsroom's fixed LibraPay address. */
    private function backref(): string
    {
        return route('payments.back', ['driver' => self::KEY]);
    }

    /** What LibraPay wants to know about the order and the buyer: PHP-serialized, base64. */
    private function custom(PaymentRequest $request, string $amount): string
    {
        $limit = static fn (string $value, int $length): string => Str::limit($value, $length, '');

        return base64_encode(serialize([
            'ProductsData' => [['ItemName' => $limit($request->description, 255), 'Quantity' => '1', 'Price' => $amount]],
            'UserData' => [
                'LoginName' => $limit($request->email, 50),
                'Email' => $limit($request->email, 50),
                'Name' => $limit($request->name, 255),
                'Cnp' => '',
                'Phone' => $limit($request->phone, 50),
                'BillingName' => $limit($request->name, 100),
                'BillingEmail' => $limit($request->email, 100),
                'BillingPhone' => $limit($request->phone, 50),
            ],
        ]));
    }
}
