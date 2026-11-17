<?php

declare(strict_types=1);

use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Models\Payment;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Platform\Models\WebhookCall;
use Brick\Money\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/*
| NETOPIA: the hosted card page from payment/card/start, and the IPN as a JWT
| signed over the raw body. A test key pair stands in for NETOPIA's. Copied
| from SyncSHOP, with a payment started directly instead of a shop order.
*/
beforeEach(function (): void {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $private);
    $this->privateKey = $private;
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => 'netopia', 'is_enabled' => true, 'credentials' => [
        'api_key' => 'test-api-key',
        'pos_signature' => 'AAAA-BBBB-CCCC-DDDD-EEEE',
        'base_url' => 'https://secure.sandbox.netopia-payments.com',
        'public_key' => openssl_pkey_get_details($key)['key'],
    ]]);
});

/** A card payment of 69,90 lei, started. */
function startNetopiaPayment(): PaymentStart
{
    return resolve(Payments::class)->start(new PaymentOrder('membership', 1, Money::ofMinor(6990, 'RON'), 'Membru, lunar', 'ana@example.ro', 'Ana Vasile', 'ro', url('/multumim'), 1));
}

/** NETOPIA's notification token over a body. */
function netopiaToken(string $body, string $privateKey, string $audience = 'AAAA-BBBB-CCCC-DDDD-EEEE'): string
{
    $encode = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    $head = $encode((string) json_encode(['typ' => 'JWT', 'alg' => 'RS512']));
    $claims = $encode((string) json_encode(['iss' => 'NETOPIA Payments', 'aud' => [$audience], 'sub' => base64_encode(hash('sha512', $body, true)), 'exp' => time() + 300]));
    openssl_sign($head.'.'.$claims, $signature, $privateKey, OPENSSL_ALGO_SHA512);

    return $head.'.'.$claims.'.'.$encode($signature);
}

it('sends the buyer to NETOPIA\'s card page and settles the order on its signed notification', function (): void {
    Http::fake(['secure.sandbox.netopia-payments.com/*' => Http::response(['payment' => ['paymentURL' => 'https://secure.sandbox.netopia-payments.com/ui/card?p=XYZ', 'ntpID' => '1234567', 'status' => 1]])]);

    expect(startNetopiaPayment()->redirectUrl)->toBe('https://secure.sandbox.netopia-payments.com/ui/card?p=XYZ');

    $payment = Payment::query()->sole();

    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://secure.sandbox.netopia-payments.com/payment/card/start'
        && $request->header('Authorization') === ['test-api-key']
        && $request['order']['orderID'] === $payment->reference
        && $request['order']['amount'] === 69.9
        && $request['order']['posSignature'] === 'AAAA-BBBB-CCCC-DDDD-EEEE'
        && str_ends_with($request['config']['notifyUrl'], '/webhooks/payment/netopia'));
    expect($payment->provider_reference)->toBe('1234567')
        ->and(DB::table('integration_logs')->where('operation', 'start')->value('request'))->not->toContain('test-api-key');

    // Back from the card page: NETOPIA's return proves nothing, so the payment still waits.
    Http::fake(['secure.sandbox.netopia-payments.com/*' => Http::response(['payment' => ['status' => 1]])]);
    $this->get('/payments/return/'.$payment->reference)->assertRedirect(url('/multumim').'?payment='.$payment->reference);
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Awaiting);

    $body = (string) json_encode(['order' => ['orderID' => $payment->reference], 'payment' => ['status' => 3, 'ntpID' => '1234567', 'amount' => 69.90, 'message' => 'Tranzactie aprobata']]);

    // The same token on a changed body is refused.
    $tampered = str_replace('69.9', '1.0', $body);
    $this->call('POST', '/webhooks/payment/netopia', server: ['HTTP_VERIFICATION_TOKEN' => netopiaToken($body, $this->privateKey), 'CONTENT_TYPE' => 'application/json'], content: $tampered)
        ->assertOk()->assertContent('{"errorType":0,"errorCode":0,"errorMessage":""}');
    expect(WebhookCall::query()->sole()->accepted)->toBeFalse()
        ->and($payment->refresh()->outcome)->toBe(PaymentOutcome::Awaiting);

    $this->call('POST', '/webhooks/payment/netopia', server: ['HTTP_VERIFICATION_TOKEN' => netopiaToken($body, $this->privateKey), 'CONTENT_TYPE' => 'application/json'], content: $body)->assertOk();

    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid);
});

it('refuses a notification meant for another point of sale', function (): void {
    Http::fake(['*' => Http::response(['payment' => ['paymentURL' => 'https://netopia.test/pay', 'ntpID' => '1']])]);
    startNetopiaPayment();
    $payment = Payment::query()->sole();

    $body = (string) json_encode(['order' => ['orderID' => $payment->reference], 'payment' => ['status' => 3, 'amount' => 69.90]]);
    $this->call('POST', '/webhooks/payment/netopia', server: ['HTTP_VERIFICATION_TOKEN' => netopiaToken($body, $this->privateKey, 'OTHER-POS'), 'CONTENT_TYPE' => 'application/json'], content: $body);

    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Awaiting);
});

it('closes the attempt when NETOPIA will not start a payment, so the reader can try again', function (): void {
    Http::fake(['*' => Http::response(['error' => ['code' => '99', 'message' => 'Invalid signature']], 400)]);

    expect(static fn (): PaymentStart => startNetopiaPayment())->toThrow(RuntimeException::class);
    expect(Payment::query()->sole()->outcome)->toBe(PaymentOutcome::Cancelled)
        ->and(Payment::query()->sole()->reason_message)->toBe('NETOPIA: Invalid signature');
});
