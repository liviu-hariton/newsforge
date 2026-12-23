<?php

declare(strict_types=1);

namespace App\Modules\Podcasts;

use App\Enums\Permission;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Podcasts\Contracts\PodcastPages;
use App\Modules\Podcasts\Library\DatabasePodcastPages;
use Override;

/**
 * Podcasts (PLAN › Podcast feed): shows with episodes, a public page per
 * show and per episode, and an RSS feed for Apple Podcasts, Spotify and
 * every other app. The audio is served only from the episode's time.
 */
final class PodcastsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(PodcastPages::class, DatabasePodcastPages::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'podcasts.menu', route: 'admin.podcasts.index', icon: 'headphones', active: 'admin.podcasts.*', order: 40, permissions: [Permission::PodcastsManage->value], group: MenuGroup::Site));
    }
}
