<?php

declare(strict_types=1);

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Install\BackgroundWork;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Tries;

/** Proves a queue worker runs: it only notes when it ran (install wizard, background work step). */
#[Tries(1)]
final class QueueProbe implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public function __construct(public string $token) {}

    public function handle(BackgroundWork $work): void
    {
        $work->answered($this->token);
    }
}
