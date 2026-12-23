<?php

declare(strict_types=1);

namespace App\Modules\Storylines;

use App\Enums\Permission;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Storylines\Contracts\StorylinePages;
use App\Modules\Storylines\Contracts\Storylines;
use App\Modules\Storylines\Library\DatabaseStorylines;
use Override;

/**
 * Storylines (PLAN › Developing-story timeline): a developing story told
 * over several stories gets one timeline page, and each of its stories
 * points readers to the latest others.
 */
final class StorylinesServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(Storylines::class, DatabaseStorylines::class);
        $this->app->bind(StorylinePages::class, DatabaseStorylines::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'storylines.menu', route: 'admin.storylines.index', icon: 'timeline', active: 'admin.storylines.*', order: 30, permissions: [Permission::StorylinesManage->value], group: MenuGroup::Site));
    }
}
