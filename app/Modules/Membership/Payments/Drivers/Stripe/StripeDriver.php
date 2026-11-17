<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\Stripe;

use App\Modules\Membership\Contracts\PaymentDriver;
use App\Modules\Membership\Contracts\SupportsRecurring;
use App\Modules\Membership\Data\CardToken;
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
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Stripe Checkout (adapted from ELVPro, over plain HTTP instead of the SDK):
 * a Checkout Session for the order total, the buyer pays on Stripe's page.
 * Webhooks are verified with the endpoint's signing secret (the
 * Stripe-Signature HMAC over "timestamp.body", five minutes of tolerance);
 * the return is checked by reading the session back from Stripe. Charges in
 * the order's own currency. Refunds through the payment intent.
 */
final readonly class StripeDriver implements ChecksConnection, PaymentDriver, SupportsRecurring
{
    public const string KEY = 'stripe';

    private const string API = 'https://api.stripe.com/v1';

    private const int TIMEOUT = 20;

    private const int TOLERANCE = 300;

    public function __construct(
        private DriverConfig $config,
        private IntegrationLog $log,
    ) {}

    public function start(PaymentRequest $request): PaymentStart
    {
        $currency = strtolower($request->amount->getCurrency()->getCurrencyCode());
        $form = [
            'mode' => 'payment',
            'client_reference_id' => $request->reference,
            'customer_email' => $request->email,
            'locale' => $request->locale === 'en' ? 'en' : 'ro',
            // Stripe puts the session id in place of the placeholder.
            'success_url' => $request->returnUrl.(str_contains($request->returnUrl, '?') ? '&' : '?').'session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $request->returnUrl,
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => $currency, 'unit_amount' => $request->amount->getMinorAmount()->toInt(), 'product_data' => ['name' => $request->description]]]],
            'metadata' => ['reference' => $request->reference, 'order' => $request->orderNumber],
            'payment_intent_data' => ['metadata' => ['reference' => $request->reference, 'order' => $request->orderNumber]],
        ];

        // A subscription's first payment: Stripe keeps the card on a customer for off-session renewals.
        if ($request->saveCard) {
            $form['customer_creation'] = 'always';
            $form['payment_intent_data']['setup_future_usage'] = 'off_session';
            $form['metadata']['save_card'] = '1';
        }

        $response = $this->call('start', $request->reference, fn (PendingRequest $http): Response => $http->post(self::API.'/checkout/sessions', $form), $form);
        $url = $response->json('url');
        $id = $response->json('id');

        if ($response->failed() || ! is_string($url) || ! is_string($id)) {
            throw new RuntimeException($this->error($response));
        }

        return new PaymentStart(redirectUrl: $url, providerReference: $id);
    }

    public function notification(IncomingWebhook $webhook): PaymentResult
    {
        if (! $this->signed((string) $webhook->header('Stripe-Signature'), $webhook->body)) {
            return PaymentResult::invalid('Stripe signature did not verify.');
        }

        $event = json_decode($webhook->body, true);
        $type = is_array($event) && is_string($event['type'] ?? null) ? $event['type'] : '';
        $object = is_array($event) ? data_get($event, 'data.object') : null;

        if (! is_array($object)) {
            return PaymentResult::invalid('Stripe sent no event object.');
        }

        if (str_starts_with($type, 'checkout.session.')) {
            return $this->withCard($this->fromSession($object, $type), $object);
        }

        if ($type === 'payment_intent.payment_failed') {
            $reference = data_get($object, 'metadata.reference');
            $message = data_get($object, 'last_payment_error.message');
            $code = data_get($object, 'last_payment_error.decline_code') ?? data_get($object, 'last_payment_error.code');

            return new PaymentResult(true, is_string($reference) ? $reference : null, PaymentOutcome::Declined, is_string($object['id'] ?? null) ? $object['id'] : null, reasonCode: is_string($code) ? $code : $type, reasonMessage: is_string($message) ? $message : null);
        }

        // Events this shop does not act on: verified, but about no payment of ours.
        return new PaymentResult(true, null, PaymentOutcome::Unverifiable, reasonCode: $type);
    }

    public function returned(string $reference, array $query): ?PaymentResult
    {
        return null;
    }

    /** Reads the session back from Stripe: authoritative, so the unsigned return needs no proof. */
    public function status(string $reference, ?string $providerReference): PaymentResult
    {
        if ($providerReference === null || ! str_starts_with($providerReference, 'cs_')) {
            return new PaymentResult(true, $reference, PaymentOutcome::Awaiting, $providerReference);
        }

        $response = $this->call('status', $reference, fn (PendingRequest $http): Response => $http->get(self::API.'/checkout/sessions/'.$providerReference));
        $session = $response->json();

        if ($response->failed() || ! is_array($session)) {
            return new PaymentResult(false, $reference, PaymentOutcome::Unverifiable, $providerReference);
        }

        return $this->withCard($this->fromSession($session, 'checkout.session.read'), $session);
    }

    /**
     * A renewal: an off-session PaymentIntent on the saved card, confirmed at
     * once. A card that needs the buyer (3-D Secure) comes back declined with
     * `authentication_required`; the shop then sends the buyer a payment link.
     */
    public function charge(PaymentRequest $request, CardToken $card): PaymentResult
    {
        $form = [
            'amount' => $request->amount->getMinorAmount()->toInt(),
            'currency' => strtolower($request->amount->getCurrency()->getCurrencyCode()),
            'customer' => $card->customer,
            'payment_method' => $card->token,
            'off_session' => 'true',
            'confirm' => 'true',
            'description' => $request->description,
            'metadata' => ['reference' => $request->reference, 'order' => $request->orderNumber],
        ];

        $response = $this->call('charge', $request->reference, fn (PendingRequest $http): Response => $http->withHeaders(['Idempotency-Key' => $request->reference])->post(self::API.'/payment_intents', $form), $form);
        $intent = $response->json('error.payment_intent') ?? $response->json();

        if (! is_array($intent) || ! is_string($intent['id'] ?? null)) {
            return new PaymentResult(true, $request->reference, PaymentOutcome::Declined, reasonCode: 'error', reasonMessage: $this->error($response));
        }

        $status = $intent['status'] ?? null;
        $code = $response->json('error.decline_code') ?? $response->json('error.code');
        $amount = $intent['amount'] ?? null;
        $currency = $intent['currency'] ?? null;

        return new PaymentResult(
            true,
            $request->reference,
            $status === 'succeeded' ? PaymentOutcome::Paid : PaymentOutcome::Declined,
            $intent['id'],
            is_int($amount) && is_string($currency) ? Money::ofMinor($amount, strtoupper($currency)) : null,
            $status === 'succeeded' ? null : ($status === 'requires_action' ? 'authentication_required' : (is_string($code) ? $code : (is_string($status) ? $status : 'declined'))),
            $status === 'succeeded' ? null : $this->error($response),
        );
    }

    public function refund(string $reference, ?string $providerReference, Money $amount): RefundResult
    {
        $intent = $providerReference;

        if ($providerReference !== null && str_starts_with($providerReference, 'cs_')) {
            $session = $this->call('session', $reference, fn (PendingRequest $http): Response => $http->get(self::API.'/checkout/sessions/'.$providerReference))->json();
            $intent = is_array($session) && is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null;
        }

        if ($intent === null) {
            return RefundResult::failed('Stripe: no payment intent for '.$reference.'.');
        }

        $form = ['payment_intent' => $intent, 'amount' => $amount->getMinorAmount()->toInt(), 'metadata' => ['reference' => $reference]];
        $response = $this->call('refund', $reference, fn (PendingRequest $http): Response => $http->post(self::API.'/refunds', $form), $form);
        $id = $response->json('id');

        return $response->successful() && is_string($id) ? RefundResult::executed($id) : RefundResult::failed($this->error($response));
    }

    public function acknowledgement(): ?string
    {
        return null;
    }

    public function checkConnection(): CheckReport
    {
        $response = $this->call('balance', null, fn (PendingRequest $http): Response => $http->get(self::API.'/balance'));
        $live = $response->json('livemode');

        return new CheckReport([
            new CheckStep('credentials', $response->successful() ? CheckStep::PASSED : CheckStep::FAILED, $response->successful() ? ($live === true ? 'live' : 'test') : $this->error($response)),
            new CheckStep('webhook', $this->config->string('webhook_secret') !== '' ? CheckStep::PASSED : CheckStep::WARNING, route('webhooks', ['family' => 'payment', 'driver' => self::KEY])),
        ], 'membership.stripe.steps');
    }

    /**
     * A paid session that saved the card: the card is read from its
     * PaymentIntent (payment method, customer, brand, last four, expiry).
     *
     * @param  array<array-key, mixed>  $session
     */
    private function withCard(PaymentResult $result, array $session): PaymentResult
    {
        $intent = $session['payment_intent'] ?? null;

        if ($result->outcome !== PaymentOutcome::Paid || data_get($session, 'metadata.save_card') !== '1' || ! is_string($intent)) {
            return $result;
        }

        $response = $this->call('card', $result->reference, fn (PendingRequest $http): Response => $http->get(self::API.'/payment_intents/'.$intent, ['expand' => ['payment_method']]));
        $method = $response->json('payment_method');
        $customer = $response->json('customer') ?? $session['customer'] ?? null;

        if ($response->failed() || ! is_array($method) || ! is_string($method['id'] ?? null)) {
            return $result;
        }

        $brand = data_get($method, 'card.brand');
        $last4 = data_get($method, 'card.last4');
        $month = data_get($method, 'card.exp_month');
        $year = data_get($method, 'card.exp_year');

        return new PaymentResult($result->signatureValid, $result->reference, $result->outcome, $result->providerReference, $result->amount, $result->reasonCode, $result->reasonMessage, $result->fee,
            new CardToken($method['id'], is_string($customer) ? $customer : null, is_string($brand) ? $brand : null, is_string($last4) ? $last4 : null, is_int($month) ? $month : null, is_int($year) ? $year : null));
    }

    /**
     * The Stripe-Signature check: an HMAC-SHA256 of "t.body" with the
     * endpoint secret matching one of the v1 signatures, and a recent t.
     */
    private function signed(string $header, string $body): bool
    {
        $secret = $this->config->string('webhook_secret');
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($secret === '' || $timestamp === null || abs(time() - $timestamp) > self::TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        return array_any($signatures, static fn (string $signature): bool => hash_equals($expected, $signature));
    }

    /** @param array<array-key, mixed> $session */
    private function fromSession(array $session, string $type): PaymentResult
    {
        $reference = $session['client_reference_id'] ?? data_get($session, 'metadata.reference');
        $paid = ($session['payment_status'] ?? null) === 'paid';
        $outcome = match (true) {
            $paid => PaymentOutcome::Paid,
            ($session['status'] ?? null) === 'expired' || $type === 'checkout.session.expired' => PaymentOutcome::Cancelled,
            $type === 'checkout.session.async_payment_failed' => PaymentOutcome::Declined,
            default => PaymentOutcome::Awaiting,
        };
        $amount = $session['amount_total'] ?? null;
        $currency = $session['currency'] ?? null;

        return new PaymentResult(
            true,
            is_string($reference) ? $reference : null,
            $outcome,
            is_string($session['id'] ?? null) ? $session['id'] : null,
            is_int($amount) && is_string($currency) ? Money::ofMinor($amount, strtoupper($currency)) : null,
            $type,
            $outcome === PaymentOutcome::Cancelled ? 'Stripe a închis sesiunea de plată înainte ca plata să fie făcută.' : null,
        );
    }

    /**
     * One call, logged (the secret key never is).
     *
     * @param  callable(PendingRequest): Response  $send
     * @param  array<array-key, mixed>|null  $payload
     */
    private function call(string $operation, ?string $reference, callable $send, ?array $payload = null): Response
    {
        $began = hrtime(true);
        $response = $send(Http::withToken($this->config->string('secret_key'))->asForm()->acceptJson()->timeout(self::TIMEOUT));
        $json = $response->json();

        // Saved-card calls carry the card's and customer's ids (and billing details): the log keeps only the outcome.
        if (in_array($operation, ['charge', 'card'], true)) {
            $payload = $payload !== null ? ['amount' => $payload['amount'] ?? null, 'currency' => $payload['currency'] ?? null] : null;
            $json = is_array($json) ? array_filter(['id' => $json['id'] ?? data_get($json, 'error.payment_intent.id'), 'status' => $json['status'] ?? data_get($json, 'error.payment_intent.status'), 'error' => data_get($json, 'error.code')], static fn (mixed $value): bool => $value !== null) : null;
        }

        $this->log->record(DriverFamily::Payment, self::KEY, $operation, $reference, $payload, is_array($json) ? $json : null, $response->status(), (int) ((hrtime(true) - $began) / 1_000_000));

        return $response;
    }

    private function error(Response $response): string
    {
        $message = $response->json('error.message');

        return 'Stripe: '.(is_string($message) && $message !== '' ? $message : 'HTTP '.$response->status());
    }
}
