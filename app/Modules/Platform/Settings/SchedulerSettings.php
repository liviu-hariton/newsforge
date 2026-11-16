<?php

declare(strict_types=1);

namespace App\Modules\Platform\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The scheduler's lockdown switch: while paused, no scheduled task starts
 * (during an incident or a large migration). Runs started by hand still work.
 */
final class SchedulerSettings extends Settings
{
    public bool $paused = false;

    public static function group(): string
    {
        return 'scheduler';
    }
}
