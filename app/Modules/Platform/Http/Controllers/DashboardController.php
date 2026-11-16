<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Enums\Permission;
use App\Modules\Platform\Scheduler\Heartbeat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class DashboardController
{
    public function __invoke(Request $request, Heartbeat $heartbeat): View
    {
        $mayFix = $request->user()?->canAny([Permission::SchedulerManage->value, Permission::SystemView->value]) ?? false;

        return view('platform.dashboard', [
            // The most common mistake on a new install: no crontab line for the scheduler.
            'schedulerStopped' => $mayFix && ! $heartbeat->isAlive(),
        ]);
    }
}
