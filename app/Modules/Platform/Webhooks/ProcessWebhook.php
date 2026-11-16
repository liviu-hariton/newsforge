<?php

declare(strict_types=1);

namespace App\Modules\Platform\Webhooks;

use App\Modules\Platform\Contracts\WebhookHandlers;
use App\Modules\Platform\Data\WebhookOutcome;
use App\Modules\Platform\Models\WebhookCall;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Acts on a stored webhook once (PLAN › Rules: verify signature, store raw,
 * process on queue, idempotent). A call already processed is left alone;
 * the handler checks the signature through the driver.
 */
#[Backoff([10, 60, 300, 900])]
#[Tries(5)]
final class ProcessWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly int $webhookCallId) {}

    public function handle(WebhookHandlers $handlers): void
    {
        DB::transaction(function () use ($handlers): void {
            $call = WebhookCall::query()->whereKey($this->webhookCallId)->lockForUpdate()->first();

            if (! $call instanceof WebhookCall || $call->processed_at !== null) {
                return;
            }

            $call->increment('attempts');
            $outcome = $handlers->for($call->family)?->handle($call->toIncoming()) ?? WebhookOutcome::rejected('No handler for '.$call->family->value.'.');

            $call->update(['processed_at' => now(), 'accepted' => $outcome->accepted, 'reference' => $outcome->reference, 'message' => $outcome->message]);
        });
    }
}
