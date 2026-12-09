<?php

declare(strict_types=1);

namespace App\Modules\Api\Actions;

use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Webhooks\Signature;

/**
 * Adds or changes an endpoint. A new one gets its signing secret, shown once;
 * switching one back on clears its run of failures.
 */
final readonly class SaveWebhook
{
    /**
     * @param  array{url: string, description: string|null, events: list<string>, is_active: bool}  $data
     * @return array{endpoint: WebhookEndpoint, secret: string|null} the secret only for a new endpoint
     */
    public function handle(WebhookEndpoint $endpoint, array $data, int $userId): array
    {
        $secret = null;

        if (! $endpoint->exists) {
            $secret = Signature::secret();
            $endpoint->secret = $secret;
            $endpoint->user_id = $userId;
        }

        $reactivated = $endpoint->exists && ! $endpoint->is_active && $data['is_active'];
        $endpoint->fill([
            'url' => $data['url'],
            'description' => $data['description'],
            'events' => array_values(array_unique($data['events'])),
            'is_active' => $data['is_active'],
            ...($reactivated ? ['failures' => 0, 'disabled_at' => null] : []),
        ])->save();

        return ['endpoint' => $endpoint, 'secret' => $secret];
    }
}
