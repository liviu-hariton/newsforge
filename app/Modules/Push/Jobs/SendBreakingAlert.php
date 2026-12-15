<?php

declare(strict_types=1);

namespace App\Modules\Push\Jobs;

use App\Modules\Push\Actions\SendAlert;
use App\Modules\Push\Data\PushMessage;
use App\Modules\Push\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/** A breaking-news alert to every browser in the edition that asked for them. */
#[Timeout(600)]
#[Tries(1)]
final class SendBreakingAlert implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $locale, public string $title, public string $body, public string $url) {}

    public function handle(SendAlert $send): void
    {
        $ids = [];

        foreach (PushSubscription::query()->where('locale', $this->locale)->where('breaking', true)->orderBy('id')->pluck('id') as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        $send->handle($ids, new PushMessage($this->title, $this->body, $this->url, 'breaking', urgent: true));
    }
}
