<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\EuPlatesc;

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
 * EuPlătesc (lifted from ELVPro and adapted): a hosted form of signed fields
 * posted to the bank's page. Requests and answers are signed with an
 * HMAC-MD5 over length-prefixed fields, with the merchant key EuPlătesc
 * issues (hex). The answer reaches the shop twice, both signed: posted to
 * the notification address and with the buyer to the return address, both
 * set in the EuPlătesc panel. No status or refund API: refunds from the
 * EuPlătesc panel. Charges in RON; the invoice id is the numeric reference.
 */
final readonly class EuPlatescDriver implements ChecksConnection, PaymentDriver
{
    public const string KEY = 'euplatesc';

    private const string ENDPOINT = 'https://secure.euplatesc.ro/tdsprocess/tranzactd.php';

    private const string ALGORITHM = 'md5';

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function start(PaymentRequest $request): PaymentStart
    {
        $amount = RonAmount::decimal(RonAmount::of($request->amount, 'EuPlătesc'));
        $fields = [
            'amount' => $amount,
            'curr' => 'RON',
            'invoice_id' => $request->merchantReference,
            'order_desc' => Str::limit($request->description, 128, ''),
            'merch_id' => $this->config->string('merchant_id'),
            'timestamp' => gmdate('YmdHis'),
            'nonce' => bin2hex(random_bytes(16)),
        ];
        $fields['fp_hash'] = Signature::sign(Signature::compose(array_map(static fn (string $value): array => [Signature::PREFIXED, $value], array_values($fields))), $this->config->string('key'), self::ALGORITHM);
        $fields += ['fname' => $request->name, 'email' => $request->email, 'phone' => $request->phone];

        $this->log->record(DriverFamily::Payment, self::KEY, 'start', $request->reference, $fields);

        return new PaymentStart(html: HostedForm::html(self::ENDPOINT, $fields));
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

    public function acknowledgement(): ?string
    {
        return null;
    }

    public function checkConnection(): CheckReport
    {
        $key = $this->config->string('key');
        $complete = $this->config->string('merchant_id') !== '' && ctype_xdigit($key) && strlen($key) % 2 === 0;

        return new CheckReport([
            new CheckStep('credentials', $complete ? CheckStep::PASSED : CheckStep::FAILED),
            new CheckStep('return', CheckStep::WARNING, route('payments.back', ['driver' => self::KEY])),
            new CheckStep('ipn', CheckStep::WARNING, route('webhooks', ['family' => 'payment', 'driver' => self::KEY])),
        ], 'membership.euplatesc.steps');
    }

    /** @param array<array-key, mixed> $fields */
    private function verify(array $fields): PaymentResult
    {
        $get = static fn (string $name): string => is_scalar($fields[$name] ?? null) ? trim((string) $fields[$name]) : '';

        if ($this->config->string('key') === '' || $get('fp_hash') === '') {
            return PaymentResult::invalid('EuPlătesc answer is not signed.');
        }

        $data = Signature::compose(array_map(static fn (string $name): array => [Signature::PREFIXED, $get($name)], ['amount', 'curr', 'invoice_id', 'ep_id', 'merch_id', 'action', 'message', 'approval', 'timestamp', 'nonce']));

        if (! Signature::matches(Signature::sign($data, $this->config->string('key'), self::ALGORITHM), $get('fp_hash')) || $get('merch_id') !== $this->config->string('merchant_id')) {
            return PaymentResult::invalid('EuPlătesc signature did not verify.');
        }

        $paid = $get('action') === '0';

        return new PaymentResult(
            true,
            $get('invoice_id') !== '' ? $get('invoice_id') : null,
            $paid ? PaymentOutcome::Paid : PaymentOutcome::Declined,
            $get('ep_id') !== '' ? $get('ep_id') : null,
            is_numeric($get('amount')) && $get('curr') !== '' ? Money::of($get('amount'), $get('curr')) : null,
            $get('action') !== '' ? $get('action') : null,
            $paid || $get('message') === '' ? null : $get('message'),
        );
    }
}
