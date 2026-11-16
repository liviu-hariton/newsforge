<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Scheduler;

use App\Models\User;
use App\Modules\Platform\Models\ScheduledTask;
use Illuminate\Contracts\Console\Kernel as Artisan;
use Illuminate\Validation\ValidationException;

/**
 * A task defined in the admin: an existing Artisan command that is not on the
 * refused list, or a shell command when the server owner allows them.
 */
final readonly class SaveCustomTask
{
    public function __construct(private Artisan $artisan) {}

    /**
     * @param  array{name: string, type: string, command: string, cron_expression: string, timezone: string|null, timeout_seconds: int, is_enabled: bool}  $data
     */
    public function handle(User $actor, ?ScheduledTask $task, array $data): ScheduledTask
    {
        if ($data['type'] === 'shell' && ! ScheduledTask::shellAllowed()) {
            throw ValidationException::withMessages(['type' => __('platform.scheduler.shell_off')]);
        }

        if ($data['type'] === 'artisan') {
            $name = ScheduledTask::artisanName($data['command']);

            if (ScheduledTask::parseArtisan($data['command']) === null) {
                throw ValidationException::withMessages(['command' => __('platform.scheduler.command_characters')]);
            }

            if (! ScheduledTask::isAllowed($data['command'])) {
                throw ValidationException::withMessages(['command' => __('platform.scheduler.command_not_allowed', ['command' => $name, 'allowed' => implode(', ', ScheduledTask::allowedCommands())])]);
            }

            if (! array_key_exists($name, $this->artisan->all())) {
                throw ValidationException::withMessages(['command' => __('platform.scheduler.command_unknown', ['command' => $name])]);
            }
        }

        $task ??= new ScheduledTask(['created_by' => $actor->id]);
        $task->fill([...$data, 'updated_by' => $actor->id])->save();

        activity('scheduler')->causedBy($actor)->performedOn($task)->event($task->wasRecentlyCreated ? 'created' : 'updated')
            ->withProperties(['type' => $task->type, 'command' => $task->command, 'cron' => $task->cron_expression])
            ->log('scheduler.custom_saved');

        return $task;
    }
}
