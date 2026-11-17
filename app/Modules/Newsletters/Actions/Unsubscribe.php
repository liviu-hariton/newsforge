<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Actions;

use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\Subscription;

/** Takes an address off a list, at once; the row stays as the record that it left. */
final readonly class Unsubscribe
{
    public function handle(Subscription $subscription): void
    {
        if ($subscription->status === SubscriptionStatus::Unsubscribed) {
            return;
        }

        $subscription->update(['status' => SubscriptionStatus::Unsubscribed, 'unsubscribed_at' => now()]);
    }
}
