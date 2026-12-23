<?php

declare(strict_types=1);

namespace App\Modules\Contacts;

use App\Enums\Permission;
use App\Modules\Contacts\Panels\ContactsPanel;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use Override;

/**
 * The contacts directory (PLAN › Tips and contacts): sources and experts
 * linked to content, by permission; phone and e-mail encrypted and every view
 * of them logged; export and erasure. Never sent to an AI provider.
 */
final class ContactsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(EditorPanels::class)->add(ContactsPanel::class);
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'contacts.menu', route: 'admin.contacts.index', icon: 'users', active: 'admin.contacts.*', order: 50, permissions: [Permission::ContactsView->value], group: MenuGroup::Newsroom));
    }
}
