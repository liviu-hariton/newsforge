<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Jobs;

use App\Modules\Fediverse\Models\FediverseFollower;
use App\Modules\Fediverse\Support\Accounts;
use App\Modules\Fediverse\Support\HttpSignature;
use App\Modules\Fediverse\Support\Keys;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use RuntimeException;

/**
 * Posts one signed activity to one inbox. A server that is down is tried again later; one that says the inbox is gone
 * (410) loses its followers; any other refusal is final.
 */
#[Tries(5)]
final class Deliver implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $inbox, public string $body, public string $locale) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 600, 3600, 21_600];
    }

    public function handle(PublicWeb $web, Accounts $accounts, Keys $keys): void
    {
        if (! $accounts->enabled()) {
            return;
        }

        $headers = HttpSignature::sign('post', $this->inbox, $this->body, $accounts->keyId($this->locale), $keys->privatePem());
        $response = $web->post($this->inbox, $this->body, ['Content-Type' => 'application/activity+json', 'Accept' => 'application/activity+json', ...$headers], 15);

        if (! $response instanceof WebResponse || $response->status >= 500 || $response->status === 429) {
            throw new RuntimeException('The inbox did not take the activity; trying again later.');
        }

        if ($response->status === 410) {
            FediverseFollower::query()->where('inbox', $this->inbox)->orWhere('shared_inbox', $this->inbox)->delete();
        }
    }
}
