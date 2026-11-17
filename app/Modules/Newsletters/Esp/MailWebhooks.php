<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Esp;

use App\Modules\Newsletters\Contracts\ReportsDeliveryProblems;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\WebhookHandler;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use App\Modules\Platform\Data\WebhookOutcome;
use Throwable;

/**
 * /webhooks/mail/{driver}: hard bounces and complaints take the address off
 * every list for good (status "bounced"), so the newsroom keeps its sending
 * reputation and nobody who marked it as spam hears from it again.
 * Idempotent: the same report twice changes nothing more.
 */
final readonly class MailWebhooks implements WebhookHandler
{
    public function __construct(private Drivers $drivers) {}

    public function handle(IncomingWebhook $webhook): WebhookOutcome
    {
        try {
            $driver = $this->drivers->make(DriverFamily::Mail, $webhook->driver, ReportsDeliveryProblems::class);
        } catch (Throwable) {
            return WebhookOutcome::rejected('This e-mail driver does not report delivery problems.');
        }

        if (! $driver->verify($webhook)) {
            return WebhookOutcome::rejected('Signature not valid.');
        }

        $count = 0;

        foreach ($driver->problems($webhook) as $problem) {
            $count += Subscription::query()->where('email', $problem->email)->where('status', '!=', SubscriptionStatus::Bounced)
                ->update(['status' => SubscriptionStatus::Bounced, 'unsubscribed_at' => now()]);
        }

        return WebhookOutcome::accepted(null, $count.' subscription(s) stopped');
    }

    public function acknowledgement(string $driver): ?string
    {
        return null;
    }
}
