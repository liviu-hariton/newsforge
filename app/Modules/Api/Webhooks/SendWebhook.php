<?php

declare(strict_types=1);

namespace App\Modules\Api\Webhooks;

use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;

/**
 * One attempt at a delivery. A 2xx answer within ten seconds delivers it;
 * anything else is tried again after 1, 5 and 30 minutes, 2 and 6 hours,
 * then the delivery has failed. An endpoint that fails fifteen deliveries
 * in a row is switched off until someone turns it back on.
 */
#[Tries(1)]
final class SendWebhook implements ShouldQueue
{
    use Queueable;

    /** Seconds before the next attempt, after attempt 1, 2… */
    public const array RETRIES = [60, 300, 1800, 7200, 21600];

    public function __construct(public int $deliveryId) {}

    public function handle(PublicWeb $web): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);

        if (! $delivery instanceof WebhookDelivery || $delivery->status !== 'pending') {
            return;
        }

        $endpoint = $delivery->endpoint;

        if (! $endpoint->is_active) {
            $delivery->update(['status' => 'failed', 'error' => 'endpoint_off', 'next_attempt_at' => null]);

            return;
        }

        $body = (string) json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $response = $web->post($endpoint->url, $body, [
            'Content-Type' => 'application/json',
            'User-Agent' => 'Newsforge-Webhooks/1',
            'Newsforge-Event' => $delivery->event,
            'Newsforge-Delivery' => $delivery->uuid,
            'Newsforge-Signature' => Signature::header($endpoint->secret, now()->getTimestamp(), $body),
        ]);

        $attempts = $delivery->attempts + 1;
        $ok = $response instanceof WebResponse && $response->status >= 200 && $response->status < 300;

        DB::transaction(function () use ($delivery, $endpoint, $response, $attempts, $ok): void {
            $status = $response instanceof WebResponse ? $response->status : null;

            if ($ok) {
                $delivery->update(['status' => 'delivered', 'attempts' => $attempts, 'response_status' => $status, 'error' => null, 'next_attempt_at' => null, 'delivered_at' => now()]);
                $endpoint->update(['failures' => 0, 'last_success_at' => now()]);

                return;
            }

            $error = $response instanceof WebResponse ? 'http_status' : 'unreachable';
            $wait = self::RETRIES[$attempts - 1] ?? null;

            if ($wait !== null) {
                $delivery->update(['attempts' => $attempts, 'response_status' => $status, 'error' => $error, 'next_attempt_at' => now()->addSeconds($wait)]);
                dispatch(new self($delivery->id))->delay($wait);

                return;
            }

            $delivery->update(['status' => 'failed', 'attempts' => $attempts, 'response_status' => $status, 'error' => $error, 'next_attempt_at' => null]);
            $previous = WebhookEndpoint::query()->whereKey($endpoint->id)->lockForUpdate()->value('failures');
            $failures = (is_numeric($previous) ? (int) $previous : 0) + 1;
            $endpoint->update([
                'failures' => $failures,
                'last_failure_at' => now(),
                ...($failures >= WebhookEndpoint::MAX_FAILURES ? ['is_active' => false, 'disabled_at' => now()] : []),
            ]);
        });
    }
}
