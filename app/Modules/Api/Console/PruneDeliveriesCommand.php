<?php

declare(strict_types=1);

namespace App\Modules\Api\Console;

use App\Modules\Api\Models\WebhookDelivery;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Webhook deliveries are kept thirty days: long enough to see what an endpoint was sent and how it answered. */
#[Signature('api:prune-deliveries')]
#[Description('Delete webhook deliveries older than 30 days')]
final class PruneDeliveriesCommand extends Command
{
    public function handle(): int
    {
        $deleted = WebhookDelivery::query()->where('created_at', '<', now()->subDays(30))->where('status', '!=', 'pending')->delete();
        $this->info(is_int($deleted) ? (string) $deleted : '0');

        return self::SUCCESS;
    }
}
