<?php

declare(strict_types=1);

namespace App\Modules\Push\Drivers;

use App\Modules\Push\Contracts\PushSender;
use App\Modules\Push\Data\PushMessage;
use App\Modules\Push\Support\Vapid;
use GuzzleHttp\Client;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Web Push with the newsroom's own VAPID keys: no outside account, the browsers' push services carry the alert. */
final readonly class WebPushSender implements PushSender
{
    public const string KEY = 'webpush';

    public function __construct(private Vapid $vapid) {}

    public function send(array $targets, PushMessage $message): array
    {
        if ($targets === []) {
            return [];
        }

        // An alert older than an hour is no longer news: the push service drops it.
        $push = new WebPush(
            ['VAPID' => $this->vapid->credentials()],
            ['TTL' => 3600, 'urgency' => $message->urgent ? 'high' : 'normal', 'topic' => substr(preg_replace('/[^A-Za-z0-9_-]/', '', $message->tag) ?? '', 0, 32)],
            new Client(['timeout' => 20, 'connect_timeout' => 5, 'allow_redirects' => false]),
        );
        $ids = [];

        foreach ($targets as $target) {
            $ids[$target->endpoint] = $target->id;
            $push->queueNotification(Subscription::create(['endpoint' => $target->endpoint, 'publicKey' => $target->p256dh, 'authToken' => $target->auth, 'contentEncoding' => 'aes128gcm']), $message->payload());
        }

        $gone = [];

        foreach ($push->flush() as $report) {
            if ($report instanceof MessageSentReport && $report->isSubscriptionExpired() && isset($ids[$report->getEndpoint()])) {
                $gone[] = $ids[$report->getEndpoint()];
            }
        }

        return $gone;
    }
}
