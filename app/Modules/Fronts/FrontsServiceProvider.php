<?php

declare(strict_types=1);

namespace App\Modules\Fronts;

use App\Enums\Permission;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Fronts\Contracts\SiteChrome;
use App\Modules\Fronts\Http\Middleware\CountHeadlineClick;
use App\Modules\Fronts\Panels\HeadlineTestPanel;
use App\Modules\Fronts\Public\HomePage;
use App\Modules\Fronts\Public\TermPage;
use App\Modules\Fronts\Support\EloquentSiteChrome;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Routing\Router;
use Override;

/**
 * Homepage and section fronts, slots, rules, menus and the breaking banner.
 */
final class FrontsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(SiteChrome::class, EloquentSiteChrome::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        // Headline tests: the story opened from a tested headline counts the click.
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', CountHeadlineClick::class);
        $this->app->make(EditorPanels::class)->add(HeadlineTestPanel::class);

        $handlers = $this->app->make(SlugHandlers::class);
        $handlers->register(SlugHandlers::HOME, HomePage::class);
        $handlers->register(Terms::CATEGORY, TermPage::class);
        $handlers->register(Terms::TAG, TermPage::class);
        $handlers->register(Terms::TOPIC, TermPage::class);

        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'fronts.menu',
            route: 'admin.fronts.index',
            icon: 'layout-grid',
            active: 'admin.fronts.*',
            order: 10,
            permissions: [Permission::FrontsManage->value],
            group: MenuGroup::Site,
        ));
    }
}
