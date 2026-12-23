<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy;

use App\Enums\Permission;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Taxonomy\Api\CategoriesResource;
use App\Modules\Taxonomy\Api\TagsResource;
use App\Modules\Taxonomy\Api\TopicsResource;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\TaxonomyImport;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Contracts\TermUsages;
use App\Modules\Taxonomy\Slugs\DatabaseSlugRegistry;
use App\Modules\Taxonomy\Slugs\EloquentTerms;
use App\Modules\Taxonomy\Slugs\HandlerRegistry;
use App\Modules\Taxonomy\Slugs\SlugPathCache;
use App\Modules\Taxonomy\Slugs\UsageRegistry;
use App\Modules\Taxonomy\Support\ImportedTerms;
use App\Modules\Taxonomy\Support\IptcMediaTopics;
use Illuminate\Contracts\Foundation\Application;
use Override;

/**
 * Categories (ltree), tags, topics, entities and the slug registry.
 */
final class TaxonomyServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(SlugPathCache::class);
        $this->app->bind(SlugRegistry::class, DatabaseSlugRegistry::class);
        $this->app->singleton(SlugHandlers::class, HandlerRegistry::class);
        $this->app->singleton(TermUsages::class, UsageRegistry::class);
        $this->app->bind(Terms::class, EloquentTerms::class);
        $this->app->singleton(MediaTopics::class, IptcMediaTopics::class);
        $this->app->bind(TaxonomyImport::class, ImportedTerms::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // Its records in the REST API.
        $this->app->make(ApiResources::class)->add(CategoriesResource::class);
        $this->app->make(ApiResources::class)->add(TagsResource::class);
        $this->app->make(ApiResources::class)->add(TopicsResource::class);

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        // The catch-all comes last, once every module has registered its own routes.
        $this->app->booted(function (Application $app): void {
            if (! $app->routesAreCached()) {
                $this->loadRoutesFrom($this->path('Routes/public.php'));
            }
        });

        $this->app->make(AdminMenu::class)->add(new MenuItem(
            label: 'taxonomy.menu',
            route: 'admin.taxonomy.categories.index',
            icon: 'tags',
            active: 'admin.taxonomy.*',
            order: 20,
            permissions: [Permission::TaxonomyManage->value],
            group: MenuGroup::Site,
        ));
    }
}
