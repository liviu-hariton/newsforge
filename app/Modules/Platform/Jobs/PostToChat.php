<?php

declare(strict_types=1);

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\TeamChat;
use App\Modules\Platform\Data\ChatMessage;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

/** One alert to one chat. A chat that is down never holds up the newsroom: two more tries, then it is dropped. */
#[Backoff([30, 120])]
#[Tries(3)]
final class PostToChat implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $driver, public readonly ChatMessage $message) {}

    public function handle(Drivers $drivers): void
    {
        if (! $drivers->isEnabled(DriverFamily::Chat, $this->driver)) {
            return;
        }

        if (! $drivers->make(DriverFamily::Chat, $this->driver, TeamChat::class)->post($this->message)) {
            $this->release($this->attempts() === 1 ? 30 : 120);
        }
    }
}
