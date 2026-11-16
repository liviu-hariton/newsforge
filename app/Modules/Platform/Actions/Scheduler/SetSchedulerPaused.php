<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Scheduler;

use App\Models\User;
use App\Modules\Platform\Settings\SchedulerSettings;

/** The lockdown switch: no scheduled task starts while paused. */
final readonly class SetSchedulerPaused
{
    public function __construct(private SchedulerSettings $settings) {}

    public function handle(User $actor, bool $paused): void
    {
        $this->settings->paused = $paused;
        $this->settings->save();

        activity('scheduler')->causedBy($actor)->event('updated')->log($paused ? 'scheduler.paused' : 'scheduler.resumed');
    }
}
