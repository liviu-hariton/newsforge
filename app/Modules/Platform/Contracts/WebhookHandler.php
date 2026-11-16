<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\IncomingWebhook;
use App\Modules\Platform\Data\WebhookOutcome;

/**
 * Acts on a family's webhooks, on the queue. It must verify the call (the
 * driver checks the signature) and be idempotent: the same call may arrive,
 * or be retried, more than once.
 */
interface WebhookHandler
{
    public function handle(IncomingWebhook $webhook): WebhookOutcome;

    /** The exact body the provider expects back (null: an empty 200 will do). */
    public function acknowledgement(string $driver): ?string;
}
