<?php

declare(strict_types=1);

namespace App\Modules\Search;

use App\Enums\Permission;
use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\ServiceChecks;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use App\Modules\Search\Console\ProcessSearchOutboxCommand;
use App\Modules\Search\Console\RebuildSearchCommand;
use App\Modules\Search\Console\ReconcileSearchCommand;
use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Contracts\SearchPages;
use App\Modules\Search\Engines\SearchEngines;
use App\Modules\Search\Listeners\QueueChangedArticle;
use App\Modules\Search\Support\EditionSearchPages;
use App\Modules\Search\Support\SearchServiceCheck;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Override;

/**
 * The search contract and its drivers, the outbox and reconciliation.
 */
final class SearchServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(ArticleSearch::class, static fn (Application $app): ArticleSearch => $app->make(SearchEngines::class)->current());
        $this->app->bind(SearchPages::class, EditionSearchPages::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        RateLimiter::for('search', static fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));

        if ($this->app->runningInConsole()) {
            $this->commands([RebuildSearchCommand::class, ReconcileSearchCommand::class, ProcessSearchOutboxCommand::class]);
        }

        Event::listen([ArticlePublished::class, ArticleEdited::class, ArticleCorrected::class, ArticleUnpublished::class], QueueChangedArticle::class);

        $this->app->make(ServiceChecks::class)->add('search', 'search.settings.title', fn () => $this->app->make(SearchServiceCheck::class)->handle(), 20);
        $this->app->make(SettingsSections::class)->add(new SettingsSection('search.settings.title', 'search.settings.section_text', 'admin.settings.search.index', 'search', Permission::SettingsManage->value, 35));

        $tasks = $this->app->make(ScheduledTaskRegistry::class);
        $tasks->add(new ScheduledTaskDefinition('search:outbox', 'search:outbox', '* * * * *', 'search.scheduler.group', 'search.scheduler.outbox.label', 'search.scheduler.outbox.help'));
        $tasks->add(new ScheduledTaskDefinition('search:reconcile', 'search:reconcile', '30 3 * * *', 'search.scheduler.group', 'search.scheduler.reconcile.label', 'search.scheduler.reconcile.help'));
    }
}
