<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\ScheduledTaskDefinition;

/**
 * Every built-in recurring task. Modules add theirs in their service
 * provider's boot(); nothing else in the application schedules work.
 */
interface ScheduledTaskRegistry
{
    public function add(ScheduledTaskDefinition $task): void;

    /**
     * @return array<string, ScheduledTaskDefinition> keyed by task key, in registration order
     */
    public function all(): array;

    public function get(string $key): ?ScheduledTaskDefinition;
}
