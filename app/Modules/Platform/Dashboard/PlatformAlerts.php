<?php

declare(strict_types=1);

namespace App\Modules\Platform\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Platform\Data\DashboardAlert;
use App\Modules\Platform\Scheduler\Heartbeat;
use App\Support\Text;

/** Platform's dashboard alerts: the most common mistake on a new install, a scheduler that does not run. */
final readonly class PlatformAlerts
{
    public function __construct(private Heartbeat $heartbeat) {}

    /** @return list<DashboardAlert> */
    public function for(User $user): array
    {
        if (! $user->canAny([Permission::SchedulerManage->value, Permission::SystemView->value]) || $this->heartbeat->isAlive()) {
            return [];
        }

        return [new DashboardAlert(
            DashboardAlert::DANGER,
            Text::t('platform.dashboard.scheduler_stopped_title'),
            Text::t('platform.dashboard.scheduler_stopped'),
            route('admin.settings.scheduler.index'),
            Text::t('platform.dashboard.scheduler_link'),
        )];
    }
}
