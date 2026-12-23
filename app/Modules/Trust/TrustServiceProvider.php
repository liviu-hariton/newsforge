<?php

declare(strict_types=1);

namespace App\Modules\Trust;

use App\Enums\Permission;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Trust\Contracts\Ownership;
use App\Modules\Trust\Library\DatabaseOwnership;
use Override;

/**
 * Trust pages, ownership and funding data (EMFA), the accessibility statement.
 */
final class TrustServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(Ownership::class, DatabaseOwnership::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'trust.menu.ownership', route: 'admin.trust.ownership.edit', icon: 'shield-check', active: 'admin.trust.*', order: 70, permissions: [Permission::TrustManage->value], group: MenuGroup::Site));
    }
}
