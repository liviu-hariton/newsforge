<?php

declare(strict_types=1);

namespace App\Modules\Api\Actions;

use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Webhooks\SendWebhook;
use Illuminate\Support\Str;

/**
 * An event, queued for every switched-on endpoint that listens for it (or
 * for one endpoint: the test ping). Sent once the change is committed.
 */
final readonly class QueueWebhook
{
    /**
     * @param  array<string, mixed>  $data
     * @return int how many deliveries were queued
     */
    public function handle(string $event, array $data, ?WebhookEndpoint $only = null): int
    {
        $endpoints = $only instanceof WebhookEndpoint
            ? [$only]
            : WebhookEndpoint::query()->where('is_active', true)->whereJsonContains('events', $event)->get()->all();

        foreach ($endpoints as $endpoint) {
            $uuid = (string) Str::uuid();
            $delivery = WebhookDelivery::query()->create([
                'webhook_endpoint_id' => $endpoint->id,
                'uuid' => $uuid,
                'event' => $event,
                'payload' => ['id' => $uuid, 'event' => $event, 'created_at' => now()->utc()->toIso8601ZuluString(), 'data' => $data],
                'status' => 'pending',
            ]);

            dispatch(new SendWebhook($delivery->id))->afterCommit();
        }

        return count($endpoints);
    }
}
