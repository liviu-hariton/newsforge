<?php

declare(strict_types=1);

namespace App\Modules\Analytics;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Analytics\Console\RollMostReadCommand;
use App\Modules\Analytics\Contracts\MostRead;
use App\Modules\Analytics\Contracts\PageCounts;
use App\Modules\Analytics\Dashboard\AnalyticsDashboard;
use App\Modules\Analytics\Support\DatabaseCounts;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use Override;

/**
 * Page counts, most read, author and section reports, exports (PLAN ›
 * Analytics): the newsroom's own counters, keeping nothing about readers.
 */
final class AnalyticsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(MostRead::class, DatabaseCounts::class);
        $this->app->bind(PageCounts::class, DatabaseCounts::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addTile('analytics.views', fn (User $user): ?DashboardTile => $this->app->make(AnalyticsDashboard::class)->views($user), 20);
        $dashboard->addPanel('analytics.most-read', fn (User $user): ?DashboardPanel => $this->app->make(AnalyticsDashboard::class)->mostRead($user), 10);

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([RollMostReadCommand::class]);
        }

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
            key: 'analytics:most-read',
            command: 'analytics:most-read',
            cron: '*/5 * * * *',
            group: 'analytics.scheduler.group',
            label: 'analytics.scheduler.most_read.label',
            help: 'analytics.scheduler.most_read.help',
        ));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'analytics.menu', route: 'admin.analytics.index', icon: 'chart-line', active: 'admin.analytics.*', order: 10, permissions: [Permission::AnalyticsView->value], group: MenuGroup::Readership));
    }
}
