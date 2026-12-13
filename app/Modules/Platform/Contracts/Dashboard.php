<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Models\User;
use App\Modules\Platform\Data\DashboardAlert;
use App\Modules\Platform\Data\DashboardContent;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use Closure;

/**
 * The admin dashboard, filled by the modules: figures (tiles), alerts that
 * need someone now, and panels. Each closure gets the signed-in person and
 * returns nothing for someone who may not see it, so the dashboard shows
 * each person only what their permissions allow.
 */
interface Dashboard
{
    /** @param Closure(User): (DashboardTile|null) $tile */
    public function addTile(string $key, Closure $tile, int $order = 50): void;

    /** @param Closure(User): list<DashboardAlert> $alerts */
    public function addAlerts(string $key, Closure $alerts): void;

    /** @param Closure(User): (DashboardPanel|null) $panel */
    public function addPanel(string $key, Closure $panel, int $order = 50): void;

    public function for(User $user): DashboardContent;
}
