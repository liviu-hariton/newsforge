<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Scheduler;

use App\Models\User;
use App\Modules\Platform\Jobs\RunScheduledTask;
use App\Modules\Platform\Models\ScheduledTask;
use Illuminate\Validation\ValidationException;

/** Runs a task now, switched on or not, on the queue; recorded as a manual run. */
final class RunTaskNow
{
    public function handle(User $actor, ScheduledTask $task): void
    {
        if (! $task->isRunnable()) {
            throw ValidationException::withMessages(['task' => __('platform.scheduler.not_runnable')]);
        }

        dispatch(new RunScheduledTask($task->runName()));

        activity('scheduler')->causedBy($actor)->event('updated')
            ->withProperties(['task' => $task->runName()])
            ->log('scheduler.run_now');
    }
}
