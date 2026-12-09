<?php

declare(strict_types=1);

namespace App\Modules\Planning;

use App\Enums\Permission;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\ModuleServiceProvider;
use App\Modules\Planning\Contracts\EventCoverage;
use App\Modules\Planning\Data\ItemAssigned;
use App\Modules\Planning\Listeners\NotifyAssignment;
use App\Modules\Planning\Panels\PlanningPanel;
use App\Modules\Planning\Support\PlannedCoverage;
use App\Modules\Platform\Contracts\AdminMenu;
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
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(EditorPanels::class)->add(PlanningPanel::class);
        Event::listen(ItemAssigned::class, NotifyAssignment::class);
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'planning.menu', route: 'admin.planning.board', icon: 'calendar-event', active: 'admin.planning.*', order: 15, permissions: [Permission::PlanningView->value]));
    }
}
