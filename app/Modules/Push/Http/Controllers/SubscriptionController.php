<?php

declare(strict_types=1);

namespace App\Modules\Push\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Push\Contracts\BrowserAlerts;
use App\Modules\Push\Models\PushSubscription;
use App\Modules\Push\Support\Endpoints;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A browser asking for alerts, or stopping them. Only addresses at the browsers' own push services are kept (see
 * Endpoints); a signed-in reader's browser also gets alerts about what they follow, if they ask.
 */
final readonly class SubscriptionController
{
    public function store(Request $request, BrowserAlerts $alerts, ReaderAccounts $readers, Editions $editions): JsonResponse
    {
        abort_unless($alerts->available(), 404);
        $request->validate([
            'endpoint' => ['required', 'string', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9_\-]+={0,2}$/'],
            'keys.auth' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+={0,2}$/'],
            'locale' => ['required', Rule::in($editions->enabled())],
            'follows' => ['boolean'],
        ]);
        $endpoint = $request->string('endpoint')->value();
        abort_unless(Endpoints::allowed($endpoint), 422);
        $reader = $readers->current();

        PushSubscription::query()->updateOrCreate(['endpoint_hash' => hash('sha256', $endpoint)], [
            'endpoint' => $endpoint,
            'p256dh' => $request->string('keys.p256dh')->value(),
            'auth' => $request->string('keys.auth')->value(),
            'locale' => $request->string('locale')->value(),
            'reader_id' => $reader?->id,
            'breaking' => true,
            'follows' => $reader instanceof ReaderView && $request->boolean('follows', true),
        ]);

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:1000']]);
        PushSubscription::query()->where('endpoint_hash', hash('sha256', $request->string('endpoint')->value()))->delete();

        return response()->json(['ok' => true]);
    }
}
