<?php

declare(strict_types=1);

namespace App\Modules\Audience;

use App\Enums\Permission;
use App\Modules\Audience\Accounts\DatabaseReaderGroups;
use App\Modules\Audience\Accounts\DatabaseReaderLists;
use App\Modules\Audience\Accounts\SessionReaderAccounts;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderGroups;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Http\Middleware\ReaderAccountsOn;
use App\Modules\Audience\SignIn\SocialSignIn;
use App\Modules\Audience\Support\EditionReaderPages;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\SettingsSection;
use Illuminate\Routing\Router;
use Override;

/**
 * Reader accounts, groups, follows, saved items, reading history and
 * preferences (PLAN › Readers). Readers sign in through their own guard,
 * never the staff one.
 */
final class AudienceServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(ReaderAccounts::class, SessionReaderAccounts::class);
        $this->app->singleton(ReaderLists::class, DatabaseReaderLists::class);
        $this->app->singleton(ReaderPages::class, EditionReaderPages::class);
        $this->app->singleton(ReaderGroups::class, DatabaseReaderGroups::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->app->make(Router::class)->aliasMiddleware(ReaderAccountsOn::ALIAS, ReaderAccountsOn::class);
        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'audience.admin.menu', route: 'admin.readers.index', icon: 'user-circle', active: 'admin.readers.*', order: 20, permissions: [Permission::ReadersView->value], group: MenuGroup::Readership));

        $this->app->make(SettingsSections::class)->add(new SettingsSection('audience.settings.title', 'audience.settings.section_text', 'admin.settings.readers.edit', 'user-circle', Permission::SettingsManage->value, 6));

        $drivers = $this->app->make(Drivers::class);

        foreach (SocialSignIn::PROVIDERS as $key => $name) {
            $drivers->register(new DriverDefinition(DriverFamily::SignIn, $key, $name, SocialSignIn::class, [
                CredentialField::text('client_id', 'audience.integration.client_id'),
                CredentialField::secret('client_secret', 'audience.integration.client_secret'),
            ]));
        }
    }
}
