<?php

declare(strict_types=1);

namespace App\Modules\Tips;

use App\Enums\Permission;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Tips\Console\PurgeTipsCommand;
use App\Modules\Tips\Contracts\TipPage;
use App\Modules\Tips\Support\EditionTipPage;
use Override;

/**
 * Confidential tips (PLAN › Tips and contacts): a page that records nothing
 * about the sender, encrypted storage, an inbox for tips.read, deletion after
 * the retention period. Tips never reach AI providers, search or logs.
 */
final class TipsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(TipPage::class, EditionTipPage::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([PurgeTipsCommand::class]);
        }

        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'tips.menu', route: 'admin.tips.index', icon: 'inbox', active: 'admin.tips.*', order: 40, permissions: [Permission::TipsRead->value], group: MenuGroup::Newsroom));
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('tips:purge', 'tips:purge', '0 3 * * *', 'tips.scheduler.group', 'tips.scheduler.purge.label', 'tips.scheduler.purge.help'));
    }
}
