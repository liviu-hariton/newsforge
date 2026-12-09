<?php

declare(strict_types=1);

namespace App\Modules\Api\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Api\Actions\QueueWebhook;
use App\Modules\Api\Actions\SaveWebhook;
use App\Modules\Api\Models\WebhookDelivery;
use App\Modules\Api\Models\WebhookEndpoint;
use App\Modules\Api\Webhooks\SendWebhook;
use App\Modules\Api\Webhooks\Signature;
use App\Modules\Api\Webhooks\WebhookEvents;
use App\Modules\Platform\Contracts\PublicWeb;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Webhook endpoints: add one (its signing secret shown once), see what it
 * was sent and how it answered, send a test, give it a new secret, send a
 * failed delivery again, switch it off or remove it.
 */
final readonly class WebhookController
{
    public function create(): View
    {
        return view('api.admin.webhook', ['endpoint' => new WebhookEndpoint(['events' => WebhookEvents::SUBSCRIBABLE, 'is_active' => true]), 'deliveries' => []]);
    }

    public function store(Request $request, SaveWebhook $save): RedirectResponse
    {
        $result = $save->handle(new WebhookEndpoint, $this->validated($request), $this->userId($request));

        return to_route('admin.api.webhooks.show', $result['endpoint'])->with('webhook_secret', $result['secret'])->with('status', __('api.admin.webhooks.created'));
    }

    public function show(int $endpoint): View
    {
        $webhook = WebhookEndpoint::query()->findOrFail($endpoint);

        return view('api.admin.webhook', ['endpoint' => $webhook, 'deliveries' => $webhook->deliveries()->latest('id')->limit(50)->get()]);
    }

    public function update(Request $request, SaveWebhook $save, int $endpoint): RedirectResponse
    {
        $webhook = WebhookEndpoint::query()->findOrFail($endpoint);
        $save->handle($webhook, $this->validated($request), $this->userId($request));

        return to_route('admin.api.webhooks.show', $webhook)->with('status', __('api.admin.webhooks.saved'));
    }

    public function destroy(int $endpoint): RedirectResponse
    {
        WebhookEndpoint::query()->findOrFail($endpoint)->delete();

        return to_route('admin.api.index')->with('status', __('api.admin.webhooks.deleted'));
    }

    public function ping(QueueWebhook $queue, int $endpoint): RedirectResponse
    {
        $webhook = WebhookEndpoint::query()->findOrFail($endpoint);
        $queue->handle(WebhookEvents::PING, ['endpoint_id' => $webhook->id], $webhook);

        return to_route('admin.api.webhooks.show', $webhook)->with('status', __('api.admin.webhooks.pinged'));
    }

    public function secret(int $endpoint): RedirectResponse
    {
        $webhook = WebhookEndpoint::query()->findOrFail($endpoint);
        $secret = Signature::secret();
        $webhook->update(['secret' => $secret]);

        return to_route('admin.api.webhooks.show', $webhook)->with('webhook_secret', $secret);
    }

    public function retry(int $endpoint, int $delivery): RedirectResponse
    {
        $item = WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint)->where('status', 'failed')->findOrFail($delivery);
        $item->update(['status' => 'pending', 'attempts' => 0, 'error' => null, 'next_attempt_at' => null]);
        dispatch(new SendWebhook($item->id));

        return to_route('admin.api.webhooks.show', $endpoint)->with('status', __('api.admin.webhooks.retried'));
    }

    /** @return array{url: string, description: string|null, events: list<string>, is_active: bool} */
    private function validated(Request $request): array
    {
        $valid = validator($request->all(), [
            'url' => ['required', 'string', 'max:500', 'url:https'],
            'description' => ['nullable', 'string', 'max:200'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(WebhookEvents::SUBSCRIBABLE)],
            'is_active' => ['boolean'],
        ])->after(static function (Validator $validator) use ($request): void {
            $url = $request->string('url')->value();

            // Only public addresses: never this server's own network.
            if (! $validator->errors()->has('url') && ! resolve(PublicWeb::class)->allows($url)) {
                $validator->errors()->add('url', __('api.admin.webhooks.not_public'));
            }
        })->validate();

        $description = $request->string('description')->trim()->value();

        return [
            'url' => $request->string('url')->trim()->value(),
            'description' => $description !== '' ? $description : null,
            'events' => array_values(array_filter((array) $valid['events'], is_string(...))),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function userId(Request $request): int
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user->id;
    }
}
