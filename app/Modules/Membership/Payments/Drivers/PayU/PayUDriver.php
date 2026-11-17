<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\PayU;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\RefundResult;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\DriverConfig;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use Brick\Money\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayU Romania (lifted from ELVPro and adapted): OAuth client credentials
 * (the POS id and its secret) and the OpenPayU v2.1 Orders API. The buyer is
 * sent to the order's redirectUri. A notification is never trusted on its
 * own: the order is read back from PayU, and its extOrderId (ours) taken
 * from there, so a forged notification cannot pay another order. An order
 * only authorised is captured, so both POS modes settle. Charges in the
 * order's own currency.
 */
final readonly class PayUDriver implements ChecksConnection, PaymentDriver
{
    public const string KEY = 'payu';

    private const string HOST_LIVE = 'https://secure.payu.ro';

    private const string HOST_SANDBOX = 'https://secure.snd.payu.com';

    private const int TIMEOUT = 20;

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function start(PaymentRequest $request): PaymentStart
    {
        $total = (string) $request->amount->getMinorAmount()->toInt();
        $body = [
            'merchantPosId' => $this->config->string('pos_id'),
            'currencyCode' => $request->amount->getCurrency()->getCurrencyCode(),
            'totalAmount' => $total,
            'extOrderId' => $request->reference,
            'description' => $request->description,
            'customerIp' => request()->ip() ?? '127.0.0.1',
            'notifyUrl' => $request->notifyUrl,
            'continueUrl' => $request->returnUrl,
            'buyer' => array_filter(['email' => $request->email, 'phone' => $request->phone, 'firstName' => $request->name, 'language' => $request->locale === 'en' ? 'en' : 'ro']),
            'products' => [['name' => $request->description, 'unitPrice' => $total, 'quantity' => '1']],
        ];

        // PayU answers order creation with a 302 and a JSON body: do not follow it.
        $response = $this->call('start', $request->reference, fn (PendingRequest $http): Response => $http->withOptions(['allow_redirects' => false])->post($this->host().'/api/v2_1/orders', $body), $body);
        $url = $response->json('redirectUri');
        $orderId = $response->json('orderId');

        if ($response->json('status.statusCode') !== 'SUCCESS' || ! is_string($url) || $url === '') {
            $code = $response->json('status.statusCode');

            throw new RuntimeException('PayU: '.(is_string($code) ? $code : 'HTTP '.$response->status()));
        }

        return new PaymentStart(redirectUrl: $url, providerReference: is_string($orderId) ? $orderId : null);
    }

    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        $fields = $webhook->fields();
        $orderId = data_get($fields, 'order.orderId') ?? ($fields['orderId'] ?? null);

        if (! is_string($orderId) || trim($orderId) === '') {
            return PaymentResult::invalid('The PayU notification carried no order id.');
        }

        return $this->read(trim($orderId), null);
    }

    public function returned(string $reference, array $query): ?PaymentResult
    {
        return null;
    }

    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        if ($providerReference === null) {
            return new PaymentResult(true, $reference, PaymentOutcome::Awaiting);
        }

        return $this->read($providerReference, $reference);
    }

    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        if ($providerReference === null) {
            return RefundResult::failed('PayU: no order id for '.$reference.'.');
        }

        $body = ['refund' => ['description' => 'Rambursare '.$reference, 'amount' => (string) $amount->getMinorAmount()->toInt()]];
        $response = $this->call('refund', $reference, fn (PendingRequest $http): Response => $http->post($this->host().'/api/v2_1/orders/'.rawurlencode($providerReference).'/refunds', $body), $body);
        $id = $response->json('refund.refundId');

        return $response->successful() ? RefundResult::executed(is_string($id) ? $id : null) : RefundResult::failed('PayU: HTTP '.$response->status());
    }

    public function acknowledgement(): ?string
    {
        return null;
    }

    public function checkConnection(): CheckReport
    {
        try {
            $this->token(fresh: true);
        } catch (RuntimeException $failed) {
            return new CheckReport([new CheckStep('credentials', CheckStep::FAILED, $failed->getMessage())], 'membership.payu.steps');
        }

        return new CheckReport([new CheckStep('credentials', CheckStep::PASSED, $this->config->sandbox ? 'sandbox' : 'live')], 'membership.payu.steps');
    }

    /** The order as PayU has it, captured first when it is only authorised. */
    private function read(string $orderId, ?string $expected): PaymentResult
    {
        $response = $this->call('status', $expected, fn (PendingRequest $http): Response => $http->get($this->host().'/api/v2_1/orders/'.rawurlencode($orderId)));

        if ($response->failed()) {
            return PaymentResult::invalid('PayU order lookup: HTTP '.$response->status());
        }

        $order = $response->json('orders.0');

        if (! is_array($order)) {
            return new PaymentResult(true, $expected, PaymentOutcome::NotFound, $orderId);
        }

        $status = is_string($order['status'] ?? null) ? $order['status'] : '';

        if ($status === 'WAITING_FOR_CONFIRMATION' && $this->capture($orderId)) {
            $status = 'COMPLETED';
        }

        $amount = $order['totalAmount'] ?? null;
        $currency = $order['currencyCode'] ?? null;
        $reference = $order['extOrderId'] ?? null;

        return new PaymentResult(
            true,
            is_string($reference) && $reference !== '' ? $reference : null,
            match ($status) {
                'COMPLETED' => PaymentOutcome::Paid,
                'CANCELED' => PaymentOutcome::Cancelled,
                'PENDING', 'WAITING_FOR_CONFIRMATION', 'NEW' => PaymentOutcome::Awaiting,
                default => PaymentOutcome::Declined,
            },
            $orderId,
            is_numeric($amount) && is_string($currency) ? Money::ofMinor((int) $amount, $currency) : null,
            $status !== '' ? $status : null,
            $status === 'REJECTED' ? 'PayU a respins plata.' : null,
        );
    }

    private function capture(string $orderId): bool
    {
        $body = ['orderId' => $orderId, 'orderStatus' => 'COMPLETED'];
        $response = $this->call('capture', null, fn (PendingRequest $http): Response => $http->put($this->host().'/api/v2_1/orders/'.rawurlencode($orderId).'/status', $body), $body);

        return $response->successful() && $response->json('status.statusCode') === 'SUCCESS';
    }

    /**
     * One call with the bearer token, logged (the token never is).
     *
     * @param  callable(PendingRequest): Response  $send
     * @param  array<array-key, mixed>|null  $payload
     */
    private function call(string $operation, ?string $reference, callable $send, ?array $payload = null): Response
    {
        $began = hrtime(true);
        $response = $send(Http::withToken($this->token())->acceptJson()->timeout(self::TIMEOUT));
        $json = $response->json();
        $this->log->record(DriverFamily::Payment, self::KEY, $operation, $reference, $payload, is_array($json) ? $json : null, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));

        return $response;
    }

    private function token(bool $fresh = false): string
    {
        $key = 'payu:'.hash('sha256', $this->config->string('pos_id').'|'.($this->config->sandbox ? 'sandbox' : 'live'));

        if ($fresh) {
            Cache::forget($key);
        }

        $token = Cache::remember($key, now()->addMinutes(60), function (): string {
            $response = Http::asForm()->timeout(self::TIMEOUT)->post($this->host().'/pl/standard/user/oauth/authorize', ['grant_type' => 'client_credentials', 'client_id' => $this->config->string('pos_id'), 'client_secret' => $this->config->string('client_secret')]);
            $token = $response->json('access_token');
            $this->log->record(DriverFamily::Payment, self::KEY, 'authorize', null, null, null, $response->status());

            if ($response->failed() || ! is_string($token) || $token === '') {
                throw new RuntimeException(__('membership.payu.auth_failed'));
            }

            return $token;
        });

        return is_string($token) ? $token : '';
    }

    private function host(): string
    {
        return $this->config->sandbox ? self::HOST_SANDBOX : self::HOST_LIVE;
    }
}
