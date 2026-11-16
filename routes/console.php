<?php

declare(strict_types=1);

use App\Modules\Platform\Scheduler\ScheduledRuns;
use Illuminate\Console\Scheduling\Schedule;

// Every recurring task is declared by its module in the ScheduledTaskRegistry
// and managed in Settings → Scheduled tasks. Nothing else schedules work.
resolve(ScheduledRuns::class)->register(resolve(Schedule::class));
