<?php

declare(strict_types=1);

namespace App\Modules\Push\Actions;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Push\Contracts\PushSender;
use App\Modules\Push\Data\PushMessage;
use App\Modules\Push\Models\PushSubscription;

/** Sends one alert to a batch of subscriptions through the Push service, and forgets the browsers that are gone. */
final readonly class SendAlert
{
    public const int BATCH = 500;

    public function __construct(private Drivers $drivers) {}

    /** @param list<int> $subscriptionIds */
    public function handle(array $subscriptionIds, PushMessage $message): int
    {
        $driver = $this->drivers->default(DriverFamily::Push);

        if (! $driver instanceof DriverDefinition || $subscriptionIds === []) {
            return 0;
        }

        $sender = $this->drivers->make(DriverFamily::Push, $driver->key, PushSender::class);
        $sent = 0;

        foreach (array_chunk($subscriptionIds, self::BATCH) as $chunk) {
            $subscriptions = PushSubscription::query()->whereKey($chunk)->get();
            $targets = [];

            foreach ($subscriptions as $subscription) {
                $targets[] = $subscription->target();
            }

            $gone = $sender->send($targets, $message);
            PushSubscription::query()->whereKey($chunk)->whereKeyNot($gone)->update(['last_sent_at' => now()]);

            if ($gone !== []) {
                PushSubscription::query()->whereKey($gone)->delete();
            }

            $sent += count($targets) - count($gone);
        }

        return $sent;
    }
}
