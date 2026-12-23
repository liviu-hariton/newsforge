<?php

declare(strict_types=1);

namespace App\Modules\Planning;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\ModuleServiceProvider;
use App\Modules\Planning\Contracts\EventCoverage;
use App\Modules\Planning\Contracts\Pitches;
use App\Modules\Planning\Dashboard\PlanningDashboard;
use App\Modules\Planning\Data\ItemAssigned;
use App\Modules\Planning\Listeners\NotifyAssignment;
use App\Modules\Planning\Panels\PlanningPanel;
use App\Modules\Planning\Support\BoardPitches;
use App\Modules\Planning\Support\PlannedCoverage;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * The planning desk: ideas, the daily budget and assignments (PLAN ›
 * Newsroom and workflow).
 */
final class PlanningServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(EventCoverage::class, PlannedCoverage::class);
        $this->app->scoped(Pitches::class, BoardPitches::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addPanel('planning.today', fn (User $user): ?DashboardPanel => $this->app->make(PlanningDashboard::class)->today($user), 20);

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(EditorPanels::class)->add(PlanningPanel::class);
        Event::listen(ItemAssigned::class, NotifyAssignment::class);
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'planning.menu', route: 'admin.planning.board', icon: 'calendar-event', active: 'admin.planning.*', order: 20, permissions: [Permission::PlanningView->value], group: MenuGroup::Newsroom));
    }
}
