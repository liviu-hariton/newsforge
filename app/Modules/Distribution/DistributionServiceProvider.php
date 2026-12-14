<?php

declare(strict_types=1);

namespace App\Modules\Distribution;

use App\Enums\Permission;
use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\Distribution\Console\SendIndexNowCommand;
use App\Modules\Distribution\Contracts\CrawlerPolicy;
use App\Modules\Distribution\Contracts\PreferredSources;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Distribution\Contracts\TdmPolicy;
use App\Modules\Distribution\Feeds\FeedPage;
use App\Modules\Distribution\Http\TdmReservation;
use App\Modules\Distribution\Listeners\QueueChangedArticle;
use App\Modules\Distribution\Seo\GooglePreferredSources;
use App\Modules\Distribution\Seo\SchemaBuilder;
use App\Modules\Distribution\Seo\SettingsCrawlerPolicy;
use App\Modules\Distribution\Seo\SettingsTdmPolicy;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Sitemaps, IndexNow, RSS, structured data, the AI crawler policy, TDMRep,
 * llms.txt; later push, fediverse and syndication.
 */
final class DistributionServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(StructuredData::class, SchemaBuilder::class);
        $this->app->bind(PreferredSources::class, GooglePreferredSources::class);
        $this->app->bind(TdmPolicy::class, SettingsTdmPolicy::class);
        $this->app->bind(CrawlerPolicy::class, SettingsCrawlerPolicy::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/web.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(Router::class)->pushMiddlewareToGroup('web', TdmReservation::class);

        if ($this->app->runningInConsole()) {
            $this->commands([SendIndexNowCommand::class]);
        }

        $this->app->make(SlugHandlers::class)->register(SlugHandlers::FEED, FeedPage::class);
        Event::listen([ArticlePublished::class, ArticleEdited::class, ArticleCorrected::class, ArticleUnpublished::class], QueueChangedArticle::class);

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
            key: 'distribution:indexnow',
            command: 'distribution:indexnow',
            cron: '*/5 * * * *',
            group: 'distribution.scheduler.group',
            label: 'distribution.scheduler.indexnow.label',
            help: 'distribution.scheduler.indexnow.help',
        ));

        $this->app->make(SettingsSections::class)->add(new SettingsSection('distribution.settings.title', 'distribution.settings.text', 'admin.settings.seo.edit', 'world', Permission::SettingsManage->value, 40));
        $this->app->make(SettingsSections::class)->add(new SettingsSection('distribution.syndication.title', 'distribution.syndication.section_text', 'admin.syndication.index', 'rss', Permission::SyndicationManage->value, 97));
    }
}
