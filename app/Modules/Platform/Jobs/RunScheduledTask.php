<?php

declare(strict_types=1);

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Scheduler\ScheduledRuns;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;

/** "Run now" from the admin, on the queue so a long task does not hold the page. */
#[Timeout(3600)]
#[Tries(1)]
final class RunScheduledTask implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly string $runName) {}

    public function handle(ScheduledRuns $runs): void
    {
        $runs->runManually($this->runName);
    }
}
