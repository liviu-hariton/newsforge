<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\WebhookHandlers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Models\WebhookCall;
use App\Modules\Platform\Webhooks\ProcessWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Where outside services call us: /webhooks/{family}/{driver}. The call is
 * stored as it arrived, then processed on the queue; the provider gets the
 * acknowledgement it expects at once.
 */
final class WebhookController
{
    /** Headers never kept: they carry our own session or the caller's credentials. */
    private const array DROPPED = ['cookie', 'authorization', 'proxy-authorization'];

    public function __invoke(Request $request, string $family, string $driver, Drivers $drivers, WebhookHandlers $handlers): Response
    {
        $kind = DriverFamily::tryFrom($family);
        abort_unless($kind instanceof DriverFamily && $drivers->definition($kind, $driver) instanceof DriverDefinition, 404);

        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            if (! in_array(strtolower((string) $name), self::DROPPED, true)) {
                $headers[strtolower((string) $name)] = implode(', ', array_map(strval(...), array_filter($values, is_scalar(...))));
            }
        }

        $call = WebhookCall::query()->create([
            'family' => $kind,
            'driver' => $driver,
            'headers' => $headers,
            'query' => $request->query(),
            'body' => mb_substr($request->getContent(), 0, 1_000_000),
            'received_at' => now(),
        ]);

        dispatch(new ProcessWebhook($call->id));

        return response($handlers->for($kind)?->acknowledgement($driver) ?? '', 200, ['Content-Type' => 'text/plain']);
    }
}
