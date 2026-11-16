<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Scheduler;

use App\Models\User;
use App\Modules\Platform\Models\ScheduledTask;

/** "Reset to default": the saved changes are deleted and the module's default applies again. */
final class ResetBuiltInTask
{
    public function handle(User $actor, ScheduledTask $task): void
    {
        if (! $task->exists) {
            return;
        }

        activity('scheduler')->causedBy($actor)->event('updated')
            ->withProperties(['task' => $task->runName(), 'before' => $task->only(['cron_expression', 'timezone', 'is_enabled'])])
            ->log('scheduler.task_reset');

        $task->delete();
    }
}
