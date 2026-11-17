<?php

declare(strict_types=1);

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Models\Payment;
use App\Modules\Membership\Payments\Drivers\Support\GatewaySignature as Signature;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\Integration;
use App\Modules\Platform\Models\WebhookCall;
use Brick\Money\Money;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

/*
| Stripe, PayU, EuPlătesc, LibraPay and the BPC banks (ING WebPay, BT iPay):
| how each starts a card payment and what each answer must prove before an
| a payment counts as paid. Copied from SyncSHOP's Checkout tests, with a
| payment started directly instead of a shop order. Faked HTTP and test keys: confirm on each processor's
| sandbox before going live.
*/
/** @param array<string, mixed> $credentials */
function useProcessor(string $driver, array $credentials, bool $sandbox = false): void
{
    Integration::query()->create(['family' => DriverFamily::Payment, 'driver' => $driver, 'is_enabled' => true, 'sandbox' => $sandbox, 'credentials' => $credentials]);
}

/** A card payment of 69,90 lei, started: the response that sends the reader to the processor. */
function placeCardOrder(): TestResponse
{
    $start = resolve(Payments::class)->start(new PaymentOrder('membership', 1, Money::ofMinor(6990, 'RON'), 'Membru, lunar', 'ana@example.ro', 'Ana Vasile', 'ro', url('/multumim'), 1));

    return TestResponse::fromBaseResponse($start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html));
}

/** @param array<string, string> $fields */
function postForm(string $uri, array $fields): TestResponse
{
    return test()->call('POST', $uri, $fields, server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: http_build_query($fields));
}

/** @return array<string, string> the hidden fields of a hosted form */
function formFields(string $html): array
{
    preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)">/', $html, $matches, PREG_SET_ORDER);

    return array_combine(array_column($matches, 1), array_map(static fn (string $value): string => html_entity_decode($value, ENT_QUOTES), array_column($matches, 2)));
}

/** A Stripe-Signature header over a body. */
function stripeSignature(string $body, string $secret = 'whsec_test', ?int $time = null): string
{
    $time ??= time();

    return 't='.$time.',v1='.hash_hmac('sha256', $time.'.'.$body, $secret);
}

it('opens a Stripe Checkout Session and pays the order only on a correctly signed event', function (): void {
    useProcessor('stripe', ['secret_key' => 'sk_test_123', 'webhook_secret' => 'whsec_test']);
    Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);

    placeCardOrder()->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
    $payment = Payment::query()->sole();

    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
        && $request->hasHeader('Authorization', 'Bearer sk_test_123')
        && $request['client_reference_id'] === $payment->reference
        && $request['line_items'][0]['price_data']['unit_amount'] === 6990
        && $request['line_items'][0]['price_data']['currency'] === 'ron'
        && str_contains($request['success_url'], 'session_id={CHECKOUT_SESSION_ID}'));
    expect($payment->provider_reference)->toBe('cs_test_1');

    $body = (string) json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_test_1', 'client_reference_id' => $payment->reference, 'payment_status' => 'paid', 'status' => 'complete', 'amount_total' => 6990, 'currency' => 'ron']]]);

    foreach ([stripeSignature($body, 'whsec_other'), stripeSignature($body, time: time() - 600)] as $forged) {
        $this->call('POST', '/webhooks/payment/stripe', server: ['HTTP_STRIPE_SIGNATURE' => $forged, 'CONTENT_TYPE' => 'application/json'], content: $body)->assertOk();
    }

    expect(WebhookCall::query()->where('accepted', true)->count())->toBe(0)
        ->and($payment->refresh()->outcome)->toBe(PaymentOutcome::Awaiting);

    $this->call('POST', '/webhooks/payment/stripe', server: ['HTTP_STRIPE_SIGNATURE' => stripeSignature($body), 'CONTENT_TYPE' => 'application/json'], content: $body)->assertOk();

    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid)
        ->and(Payment::query()->sole()->paid_at)->not->toBeNull()
        ->and(DB::table('integration_logs')->where('driver', 'stripe')->pluck('request')->implode(' '))->not->toContain('sk_test_123');
});

it('reads a Stripe return back from Stripe and refunds through the payment intent', function (): void {
    useProcessor('stripe', ['secret_key' => 'sk_test_123', 'webhook_secret' => 'whsec_test']);
    Http::fake([
        'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_2', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_2']),
        'api.stripe.com/v1/refunds' => Http::response(['id' => 're_1', 'status' => 'succeeded']),
    ]);
    placeCardOrder();
    $payment = Payment::query()->sole();
    Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_2' => Http::response(['id' => 'cs_test_2', 'payment_status' => 'paid', 'amount_total' => 6990, 'currency' => 'ron', 'payment_intent' => 'pi_1', 'client_reference_id' => $payment->reference])]);

    $this->get('/payments/return/'.$payment->reference.'?session_id=cs_test_2')->assertRedirect(url('/multumim').'?payment='.$payment->reference);
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid);

    $refund = resolve(Drivers::class)->make(DriverFamily::Payment, 'stripe', PaymentDriver::class)->refund($payment->reference, 'cs_test_2', Money::ofMinor(2000, 'RON'));
    expect($refund->executed)->toBeTrue();
    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://api.stripe.com/v1/refunds' && $request['payment_intent'] === 'pi_1' && $request['amount'] === 2000);
});

it('creates a PayU order, and on a notification reads the order back from PayU and captures it', function (): void {
    useProcessor('payu', ['pos_id' => '300746', 'client_secret' => 'payu-secret'], sandbox: true);
    Http::fake([
        'secure.snd.payu.com/pl/standard/user/oauth/authorize' => Http::response(['access_token' => 'payu-token', 'expires_in' => 43199]),
        'secure.snd.payu.com/api/v2_1/orders' => Http::response(['status' => ['statusCode' => 'SUCCESS'], 'redirectUri' => 'https://merch-prod.snd.payu.com/pay/?orderId=PAYU1', 'orderId' => 'PAYU1'], 302),
        'secure.snd.payu.com/api/v2_1/orders/PAYU1/status' => Http::response(['status' => ['statusCode' => 'SUCCESS']]),
    ]);

    placeCardOrder()->assertRedirect('https://merch-prod.snd.payu.com/pay/?orderId=PAYU1');
    $payment = Payment::query()->sole();
    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://secure.snd.payu.com/api/v2_1/orders' && $request['extOrderId'] === $payment->reference && $request['totalAmount'] === '6990' && $request['currencyCode'] === 'RON');

    Http::fake(['secure.snd.payu.com/api/v2_1/orders/PAYU1' => Http::response(['orders' => [['orderId' => 'PAYU1', 'extOrderId' => $payment->reference, 'status' => 'WAITING_FOR_CONFIRMATION', 'totalAmount' => '6990', 'currencyCode' => 'RON']]])]);
    // The notification's own status is ignored: what counts is the order PayU reads back.
    $body = (string) json_encode(['order' => ['orderId' => 'PAYU1', 'extOrderId' => 'someone-else', 'status' => 'COMPLETED']]);
    $this->call('POST', '/webhooks/payment/payu', server: ['CONTENT_TYPE' => 'application/json'], content: $body)->assertOk();

    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid);
    Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://secure.snd.payu.com/api/v2_1/orders/PAYU1/status' && $request->method() === 'PUT' && $request['orderStatus'] === 'COMPLETED');
});

it('posts a signed EuPlătesc form, and pays only on an answer signed with the merchant key', function (): void {
    useProcessor('euplatesc', ['merchant_id' => '44840000001', 'key' => '00112233445566778899AABBCCDDEEFF']);

    $page = placeCardOrder()->assertOk()->assertSeeHtml('https://secure.euplatesc.ro/tdsprocess/tranzactd.php');
    $payment = Payment::query()->sole();
    $sent = formFields((string) $page->getContent());

    $signed = static fn (array $fields): string => Signature::sign(Signature::compose(array_map(static fn (string $value): array => [Signature::PREFIXED, $value], $fields)), '00112233445566778899AABBCCDDEEFF', 'md5');
    expect($sent['invoice_id'])->toBe($payment->merchantReference())
        ->and($sent['amount'])->toBe('69.90')
        ->and($sent['fp_hash'])->toBe($signed([$sent['amount'], $sent['curr'], $sent['invoice_id'], $sent['order_desc'], $sent['merch_id'], $sent['timestamp'], $sent['nonce']]));

    $answer = ['amount' => '69.90', 'curr' => 'RON', 'invoice_id' => $payment->merchantReference(), 'ep_id' => 'EP123', 'merch_id' => '44840000001', 'action' => '0', 'message' => 'Approved', 'approval' => '123456', 'timestamp' => gmdate('YmdHis'), 'nonce' => 'abc'];
    $answer['fp_hash'] = $signed(array_values($answer));

    // Changed after signing: the buyer comes back, nothing is paid.
    postForm('/payments/back/euplatesc', [...$answer, 'action' => '0', 'amount' => '1.00'])->assertNotFound();
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Awaiting);

    postForm('/payments/back/euplatesc', $answer)->assertRedirect(url('/multumim').'?payment='.$payment->reference);
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid)
        ->and($payment->provider_reference)->toBe('EP123')
        ->and(Payment::query()->sole()->paid_at)->not->toBeNull();
});

it('settles a LibraPay payment from its signed notification and acknowledges it with 1', function (): void {
    useProcessor('librapay', ['merchant' => '000000001', 'terminal' => '60000001', 'key' => 'A1B2C3D4E5F60718', 'merchant_name' => 'Magazin SRL', 'merchant_url' => 'https://magazin.test', 'email' => 'plati@magazin.test'], sandbox: true);

    $page = placeCardOrder()->assertOk()->assertSeeHtml('https://merchant.librapay.ro/pay_auth.php');
    $payment = Payment::query()->sole();
    $sent = formFields((string) $page->getContent());

    expect($sent['ORDER'])->toBe($payment->merchantReference())
        ->and($sent['BACKREF'])->toEndWith('/payments/back/librapay')
        ->and($sent['P_SIGN'])->toBe(Signature::sign($sent['STRING'], 'A1B2C3D4E5F60718', 'sha1'))
        ->and($sent['STRING'])->toContain('11Magazin SRL')
        ->and(unserialize(base64_decode($sent['DATA_CUSTOM']), ['allowed_classes' => false])['UserData']['Email'])->toBe('ana@example.ro');

    $answer = ['TERMINAL' => '60000001', 'TRTYPE' => '0', 'ORDER' => $payment->merchantReference(), 'AMOUNT' => '69.90', 'CURRENCY' => 'RON', 'DESC' => $sent['DESC'], 'ACTION' => '0', 'RC' => '00', 'MESSAGE' => 'Approved', 'RRN' => '', 'INT_REF' => 'LP99', 'APPROVAL' => '', 'TIMESTAMP' => gmdate('YmdHis'), 'NONCE' => 'n1'];
    $data = Signature::compose([
        ...array_map(static fn (string $key): array => [Signature::PREFIXED, $answer[$key]], ['TERMINAL', 'TRTYPE', 'ORDER', 'AMOUNT', 'CURRENCY', 'DESC', 'ACTION', 'RC', 'MESSAGE']),
        ...array_map(static fn (string $key): array => [Signature::OPTIONAL, $answer[$key]], ['RRN', 'INT_REF', 'APPROVAL']),
        ...array_map(static fn (string $key): array => [Signature::PREFIXED, $answer[$key]], ['TIMESTAMP', 'NONCE']),
    ]);

    postForm('/webhooks/payment/librapay', [...$answer, 'P_SIGN' => 'FORGED'])->assertContent('1');
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Awaiting);

    postForm('/webhooks/payment/librapay', [...$answer, 'P_SIGN' => Signature::sign($data, 'A1B2C3D4E5F60718', 'sha1')])->assertContent('1');
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid)
        ->and($payment->provider_reference)->toBe('LP99');
});

it('registers a BT iPay order, pays it only on what the bank reports, and refunds it with a reversal', function (): void {
    useProcessor('bt', ['username' => 'magazin-api', 'password' => 'bt-secret', 'base_url' => 'https://ecclients-sandbox.btrl.ro/payment/rest']);
    Http::fake([
        '*/register.do' => Http::response(['orderId' => 'b0c1-77', 'formUrl' => 'https://ecclients-sandbox.btrl.ro/payment/merchants/pay.html?mdOrder=b0c1-77']),
        '*/getOrderStatusExtended.do' => Http::sequence()
            ->push(['errorCode' => '0', 'orderStatus' => 2, 'amount' => 6990, 'currency' => '946', 'actionCode' => 0, 'actionCodeDescription' => ''])
            ->push(['errorCode' => '0', 'orderStatus' => 2, 'amount' => 6990, 'currency' => '946']),
        '*/reverse.do' => Http::response(['errorCode' => '0']),
    ]);

    placeCardOrder()->assertRedirect('https://ecclients-sandbox.btrl.ro/payment/merchants/pay.html?mdOrder=b0c1-77');
    $payment = Payment::query()->sole();
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/register.do')
        && $request['userName'] === 'magazin-api' && $request['password'] === 'bt-secret'
        && $request['orderNumber'] === $payment->merchantReference()
        && $request['amount'] === '6990' && $request['currency'] === '946'
        && $request['failUrl'] === $request['returnUrl']);

    // The return's own query proves nothing: the bank is asked.
    $this->get('/payments/return/'.$payment->reference.'?orderId=someone-else')->assertRedirect(url('/multumim').'?payment='.$payment->reference);
    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Paid)
        ->and(DB::table('integration_logs')->where('driver', 'bt')->pluck('request')->implode(' '))->not->toContain('bt-secret');
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/getOrderStatusExtended.do') && $request['orderId'] === 'b0c1-77');

    $refund = resolve(Drivers::class)->make(DriverFamily::Payment, 'bt', PaymentDriver::class)->refund($payment->reference, 'b0c1-77', Money::ofMinor(6990, 'RON'));
    expect($refund->executed)->toBeTrue();
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/reverse.do'));
    Http::assertNotSent(static fn (Request $request): bool => str_ends_with($request->url(), '/refund.do'));
});

it('sends ING WebPay no order number, settles its callback by the bank order, and reads "not found" as working credentials', function (): void {
    useProcessor('ing', ['username' => 'magazin-api', 'password' => 'ing-secret', 'base_url' => 'https://ing.test/mpi/rest']);
    Http::fake([
        'ing.test/mpi/rest/register.do' => Http::response(['orderId' => 'ing-42', 'formUrl' => 'https://ing.test/pay?mdOrder=ing-42']),
        'ing.test/mpi/rest/getOrderStatusExtended.do' => Http::sequence()
            ->push(['errorCode' => '0', 'orderStatus' => 6, 'amount' => 6990, 'currency' => '946', 'actionCode' => 116, 'actionCodeDescription' => 'Fonduri insuficiente'])
            ->push(['errorCode' => '6', 'errorMessage' => 'Order not found']),
    ]);

    placeCardOrder();
    $payment = Payment::query()->sole();
    Http::assertSent(static fn (Request $request): bool => str_ends_with($request->url(), '/register.do') && ! isset($request['orderNumber']) && $request['jsonParams'] === '{"FORCE_3DS2":true}');

    postForm('/webhooks/payment/ing', ['mdOrder' => 'ing-42', 'operation' => 'deposited', 'status' => '1'])->assertOk();

    expect($payment->refresh()->outcome)->toBe(PaymentOutcome::Declined)
        ->and($payment->reason_message)->toBe('Fonduri insuficiente')
        ->and(resolve(Drivers::class)->make(DriverFamily::Payment, 'ing', ChecksConnection::class)->checkConnection()->passed())->toBeTrue();
});
