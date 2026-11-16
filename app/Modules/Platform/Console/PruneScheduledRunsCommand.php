<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Scheduler\ScheduledRuns;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Delete scheduled task runs older than 30 days, keeping each task\'s latest 20')]
#[Signature('scheduled-runs:prune')]
final class PruneScheduledRunsCommand extends Command
{
    public function handle(ScheduledRuns $runs): int
    {
        $this->components->info(sprintf('%d run(s) deleted.', $runs->prune()));

        return self::SUCCESS;
    }
}
