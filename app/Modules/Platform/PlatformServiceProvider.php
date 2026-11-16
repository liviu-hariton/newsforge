<?php

declare(strict_types=1);

namespace App\Modules\Platform;

use App\Enums\Permission;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Console\CheckEnvironmentCommand;
use App\Modules\Platform\Console\InstallCommand;
use App\Modules\Platform\Console\InstallTokenCommand;
use App\Modules\Platform\Console\PreflightCommand;
use App\Modules\Platform\Console\PruneScheduledRunsCommand;
use App\Modules\Platform\Console\SyncPermissionsCommand;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use App\Modules\Platform\Http\Middleware\RedirectToInstaller;
use App\Modules\Platform\Navigation\Menu;
use App\Modules\Platform\Navigation\Settings;
use App\Modules\Platform\Scheduler\Registry;
use Illuminate\Routing\Router;
use Override;

final class PlatformServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(AdminMenu::class, Menu::class);
        $this->app->singleton(ScheduledTaskRegistry::class, Registry::class);
        $this->app->singleton(SettingsSections::class, Settings::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckEnvironmentCommand::class,
                InstallCommand::class,
                InstallTokenCommand::class,
                PreflightCommand::class,
                PruneScheduledRunsCommand::class,
                SyncPermissionsCommand::class,
            ]);
        }

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->loadRoutesFrom($this->path('Routes/install.php'));
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', RedirectToInstaller::class);

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
            key: 'scheduled-runs:prune',
            command: 'scheduled-runs:prune',
            cron: '20 5 * * *',
            group: 'platform.scheduler.groups.maintenance',
            label: 'platform.scheduler.tasks.prune_runs.label',
            help: 'platform.scheduler.tasks.prune_runs.help',
        ));
        $settings = $this->app->make(SettingsSections::class);
        $settings->add(new SettingsSection('platform.settings.users', 'platform.settings.users_text', 'admin.settings.users.index', 'users', Permission::UsersManage->value, 10));
        $settings->add(new SettingsSection('platform.settings.roles', 'platform.settings.roles_text', 'admin.settings.roles.index', 'settings', Permission::RolesManage->value, 20));
        $settings->add(new SettingsSection('platform.settings.scheduler', 'platform.settings.scheduler_text', 'admin.settings.scheduler.index', 'clock', Permission::SchedulerManage->value, 90));

        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'platform.menu.dashboard',
            route: 'admin.dashboard',
            icon: 'home',
            active: 'admin.dashboard',
            order: 0,
        ));
        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'platform.menu.settings',
            route: 'admin.settings',
            icon: 'settings',
            active: 'admin.settings*',
            order: 900,
            permissions: [Permission::UsersManage->value, Permission::RolesManage->value, Permission::SettingsManage->value, Permission::SchedulerManage->value],
        ));

        if ($this->componentKitEnabled()) {
            $this->loadRoutesFrom($this->path('Routes/kit.php'));
            $this->app->make(AdminMenu::class)->add(new MenuItem(
                label: 'platform.menu.kit',
                route: 'admin.kit',
                icon: 'layout-dashboard',
                active: 'admin.kit',
                order: 1000,
            ));
        }
    }

    /**
     * The component kit page is a development tool: never in production.
     */
    public function componentKitEnabled(): bool
    {
        return $this->app->environment('local', 'testing');
    }
}
