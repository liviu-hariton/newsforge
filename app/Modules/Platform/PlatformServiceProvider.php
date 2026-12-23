<?php

declare(strict_types=1);

namespace App\Modules\Platform;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Chat\ChatAlerts;
use App\Modules\Platform\Chat\DemoChat;
use App\Modules\Platform\Chat\SlackChat;
use App\Modules\Platform\Chat\TeamsChat;
use App\Modules\Platform\Consent\CookieConsent;
use App\Modules\Platform\Console\CheckEnvironmentCommand;
use App\Modules\Platform\Console\FetchRatesCommand;
use App\Modules\Platform\Console\InstallCommand;
use App\Modules\Platform\Console\InstallTokenCommand;
use App\Modules\Platform\Console\MoveMediaCommand;
use App\Modules\Platform\Console\PreflightCommand;
use App\Modules\Platform\Console\PruneScheduledRunsCommand;
use App\Modules\Platform\Console\SyncPermissionsCommand;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\ExchangeRates;
use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Contracts\MediaDisks;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\ServiceChecks;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Contracts\WebhookHandlers;
use App\Modules\Platform\Currency\DatabaseExchangeRates;
use App\Modules\Platform\Dashboard\DashboardRegistry;
use App\Modules\Platform\Dashboard\PlatformAlerts;
use App\Modules\Platform\Data\AlertType;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use App\Modules\Platform\Drivers\DatabaseDrivers;
use App\Modules\Platform\Drivers\DatabaseIntegrationLog;
use App\Modules\Platform\Editions\SettingsEditions;
use App\Modules\Platform\Editions\SettingsNewsroom;
use App\Modules\Platform\Http\Middleware\RedirectToInstaller;
use App\Modules\Platform\Install\PlatformServices;
use App\Modules\Platform\Install\ServiceRegistry;
use App\Modules\Platform\Navigation\Menu;
use App\Modules\Platform\Navigation\Settings;
use App\Modules\Platform\Notifications\DatabaseStaffNotifier;
use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Scheduler\Registry;
use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Platform\Storage\ConfiguredMediaDisks;
use App\Modules\Platform\Storage\S3Disks;
use App\Modules\Platform\Web\PinnedWeb;
use App\Modules\Platform\Webhooks\WebhookRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Override;

final class PlatformServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(ExchangeRates::class, DatabaseExchangeRates::class);
        $this->app->bind(StaffNotifier::class, DatabaseStaffNotifier::class);
        $this->app->singleton(AdminMenu::class, Menu::class);
        $this->app->singleton(Consent::class, CookieConsent::class);
        $this->app->singleton(ScheduledTaskRegistry::class, Registry::class);
        $this->app->singleton(SettingsSections::class, Settings::class);
        $this->app->singleton(ServiceChecks::class, ServiceRegistry::class);
        $this->app->singleton(Dashboard::class, DashboardRegistry::class);
        $this->app->singleton(Drivers::class, DatabaseDrivers::class);
        $this->app->scoped(Editions::class, SettingsEditions::class);
        $this->app->scoped(Newsroom::class, SettingsNewsroom::class);
        $this->app->singleton(WebhookHandlers::class, WebhookRegistry::class);
        $this->app->bind(IntegrationLog::class, DatabaseIntegrationLog::class);
        $this->app->bind(MediaDisks::class, ConfiguredMediaDisks::class);
        $this->app->bind(PublicWeb::class, PinnedWeb::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                CheckEnvironmentCommand::class,
                FetchRatesCommand::class,
                InstallCommand::class,
                InstallTokenCommand::class,
                MoveMediaCommand::class,
                PreflightCommand::class,
                PruneScheduledRunsCommand::class,
                SyncPermissionsCommand::class,
            ]);
        }

        // Settings → Storage decides the disks; read once the app is up.
        $this->app->booted(static fn (Application $app) => $app->make(S3Disks::class)->apply());
        // Settings → Newsroom's time zone and e-mail sender, over the .env.
        $this->app->booted(static fn (Application $app) => $app->make(NewsroomRuntime::class)->apply());

        $this->app->make(Dashboard::class)->addAlerts('platform', fn (User $user): array => $this->app->make(PlatformAlerts::class)->for($user));

        $services = $this->app->make(ServiceChecks::class);
        $services->add('redis', 'platform.install.services.redis', fn () => $this->app->make(PlatformServices::class)->redis(), 10);
        $services->add('storage', 'platform.settings.storage', fn () => $this->app->make(PlatformServices::class)->storage($this->app->make(StorageSettings::class)), 30);

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->loadRoutesFrom($this->path('Routes/webhooks.php'));
        $this->loadRoutesFrom($this->path('Routes/consent.php'));
        $this->loadRoutesFrom($this->path('Routes/install.php'));
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', RedirectToInstaller::class);

        // BNR publishes on banking days around 13:00; invoices in another currency need the day's rate.
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
            key: 'currency:fetch-rates',
            command: 'currency:fetch-rates',
            cron: '30 13 * * 1-5',
            group: 'platform.scheduler.groups.money',
            label: 'platform.scheduler.tasks.fetch_rates.label',
            help: 'platform.scheduler.tasks.fetch_rates.help',
        ));
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
            key: 'scheduled-runs:prune',
            command: 'scheduled-runs:prune',
            cron: '20 5 * * *',
            group: 'platform.scheduler.groups.maintenance',
            label: 'platform.scheduler.tasks.prune_runs.label',
            help: 'platform.scheduler.tasks.prune_runs.help',
        ));
        // Staff alerts in the newsroom's Slack or Teams channel; each chat picks the kinds it gets.
        $alertSwitches = array_map(static fn (AlertType $type): CredentialField => CredentialField::switch(ChatAlerts::field($type), 'platform.chat.types.'.$type->value), AlertType::cases());
        $chatFields = [CredentialField::secret('webhook_url', 'platform.chat.fields.webhook_url', help: 'platform.chat.help.webhook_url'), ...$alertSwitches];

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Chat, DemoChat::KEY, 'Demo', DemoChat::class, $alertSwitches, demo: true));
        $drivers->register(new DriverDefinition(DriverFamily::Chat, SlackChat::KEY, 'Slack', SlackChat::class, $chatFields));
        $drivers->register(new DriverDefinition(DriverFamily::Chat, TeamsChat::KEY, 'Microsoft Teams', TeamsChat::class, $chatFields));

        $settings = $this->app->make(SettingsSections::class);
        $settings->add(new SettingsSection('platform.settings.newsroom', 'platform.settings.newsroom_text', 'admin.settings.newsroom.edit', 'news', Permission::SettingsManage->value, 5));
        $settings->add(new SettingsSection('platform.settings.languages', 'platform.settings.languages_text', 'admin.settings.languages.edit', 'world', Permission::SettingsManage->value, 7));
        $settings->add(new SettingsSection('platform.settings.users', 'platform.settings.users_text', 'admin.settings.users.index', 'users', Permission::UsersManage->value, 10));
        $settings->add(new SettingsSection('platform.settings.roles', 'platform.settings.roles_text', 'admin.settings.roles.index', 'settings', Permission::RolesManage->value, 20));
        $settings->add(new SettingsSection('platform.settings.integrations', 'platform.settings.integrations_text', 'admin.settings.integrations.index', 'plug-connected', Permission::SettingsManage->value, 70));
        $settings->add(new SettingsSection('platform.settings.storage', 'platform.settings.storage_text', 'admin.settings.storage.index', 'cloud', Permission::SettingsManage->value, 80));
        $settings->add(new SettingsSection('platform.settings.scheduler', 'platform.settings.scheduler_text', 'admin.settings.scheduler.index', 'clock', Permission::SchedulerManage->value, 90));

        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'platform.menu.dashboard',
            route: 'admin.dashboard',
            icon: 'home',
            active: 'admin.dashboard',
            order: 0,
            group: MenuGroup::Top,
        ));
        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'platform.menu.settings',
            route: 'admin.settings',
            icon: 'settings',
            active: 'admin.settings*',
            order: 10,
            permissions: [Permission::UsersManage->value, Permission::RolesManage->value, Permission::SettingsManage->value, Permission::SchedulerManage->value],
            group: MenuGroup::Bottom,
        ));

        if ($this->componentKitEnabled()) {
            $this->loadRoutesFrom($this->path('Routes/kit.php'));
            $this->app->make(AdminMenu::class)->add(new MenuItem(
                label: 'platform.menu.kit',
                route: 'admin.kit',
                icon: 'layout-dashboard',
                active: 'admin.kit',
                order: 20,
                group: MenuGroup::Bottom,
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
