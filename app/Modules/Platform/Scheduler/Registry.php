<?php

declare(strict_types=1);

namespace App\Modules\Platform\Scheduler;

use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use LogicException;

final class Registry implements ScheduledTaskRegistry
{
    /** @var array<string, ScheduledTaskDefinition> */
    private array $tasks = [];

    public function add(ScheduledTaskDefinition $task): void
    {
        if (isset($this->tasks[$task->key])) {
            throw new LogicException(sprintf('Scheduled task "%s" is registered twice.', $task->key));
        }

        $this->tasks[$task->key] = $task;
    }

    public function all(): array
    {
        return $this->tasks;
    }

    public function get(string $key): ?ScheduledTaskDefinition
    {
        return $this->tasks[$key] ?? null;
    }
}
