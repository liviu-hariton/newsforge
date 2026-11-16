<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Scheduler;

use App\Models\User;
use App\Modules\Platform\Models\ScheduledTask;

/**
 * A built-in task's schedule, time zone and state. The row is kept only while
 * they differ from the module's default, and deleted once they match again.
 */
final class UpdateBuiltInTask
{
    public function handle(User $actor, ScheduledTask $task, string $cron, ?string $timezone, bool $enabled): void
    {
        $before = $task->only(['cron_expression', 'timezone', 'is_enabled']);
        $task->fill(['cron_expression' => $cron, 'timezone' => $timezone, 'is_enabled' => $enabled]);

        if ($task->matchesDefault()) {
            if ($task->exists) {
                $task->delete();
            }
        } else {
            $task->updated_by = $actor->id;
            $task->created_by ??= $actor->id;
            $task->save();
        }

        activity('scheduler')->causedBy($actor)->event('updated')
            ->withProperties(['task' => $task->runName(), 'cron' => $cron, 'timezone' => $timezone, 'enabled' => $enabled, 'before' => $before])
            ->log('scheduler.task_updated');
    }
}
