<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Scheduler;

use App\Models\User;
use App\Modules\Platform\Models\ScheduledTask;
use App\Modules\Platform\Models\ScheduledTaskRun;

/** A task defined in the admin, with its run history. */
final class DeleteCustomTask
{
    public function handle(User $actor, ScheduledTask $task): void
    {
        activity('scheduler')->causedBy($actor)->event('deleted')
            ->withProperties(['name' => $task->name, 'command' => $task->command])
            ->log('scheduler.custom_deleted');

        ScheduledTaskRun::query()->where('command', $task->runName())->delete();
        $task->delete();
    }
}
