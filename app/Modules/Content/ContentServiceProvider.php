<?php

declare(strict_types=1);

namespace App\Modules\Content;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Data\AiFeatureDefinition;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Content\Ai\CopyEdit;
use App\Modules\Content\Ai\Headlines;
use App\Modules\Content\Ai\KeyPoints;
use App\Modules\Content\Ai\SeoFields;
use App\Modules\Content\Ai\TagSuggestions;
use App\Modules\Content\Ai\Translation;
use App\Modules\Content\Api\ArticlesResource;
use App\Modules\Content\Api\AuthorsResource;
use App\Modules\Content\Api\PagesResource;
use App\Modules\Content\Audio\DemoSpeaker;
use App\Modules\Content\Audio\LaravelAiSpeaker;
use App\Modules\Content\Console\PublishDueCommand;
use App\Modules\Content\Contracts\ArticleDocuments;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\ArticleTexts;
use App\Modules\Content\Contracts\Authors;
use App\Modules\Content\Contracts\ContentImport;
use App\Modules\Content\Contracts\EditLock;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Content\Contracts\PublishGate;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Dashboard\ContentDashboard;
use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Editor\NoLocks;
use App\Modules\Content\Editor\OpenGate;
use App\Modules\Content\Editor\PanelRegistry;
use App\Modules\Content\Jobs\NarrateStory;
use App\Modules\Content\Library\ContentUsage;
use App\Modules\Content\Library\EloquentArticleDocuments;
use App\Modules\Content\Library\EloquentArticles;
use App\Modules\Content\Library\EloquentArticleTexts;
use App\Modules\Content\Library\EloquentAuthors;
use App\Modules\Content\Library\EloquentPages;
use App\Modules\Content\Library\EloquentStories;
use App\Modules\Content\Library\ImportedContent;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Public\ArticlePage;
use App\Modules\Content\Public\AuthorPage;
use App\Modules\Content\Public\StandingPage;
use App\Modules\Media\Contracts\MediaUsages;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\ConsentPurpose;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\TermUsages;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Articles, genres, revisions, corrections and pages.
 */
final class ContentServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(Articles::class, EloquentArticles::class);
        $this->app->bind(Pages::class, EloquentPages::class);
        $this->app->bind(ArticleDocuments::class, EloquentArticleDocuments::class);
        $this->app->bind(ArticleTexts::class, EloquentArticleTexts::class);
        $this->app->bind(Authors::class, EloquentAuthors::class);
        $this->app->bind(Stories::class, EloquentStories::class);
        $this->app->bind(ContentImport::class, ImportedContent::class);
        $this->app->singleton(EditorPanels::class, PanelRegistry::class);
        $this->app->bindIf(PublishGate::class, OpenGate::class);
        $this->app->bindIf(EditLock::class, NoLocks::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addTile('content.published', fn (User $user): ?DashboardTile => $this->app->make(ContentDashboard::class)->published($user), 10);
        $dashboard->addAlerts('content.embargoes', fn (User $user): array => $this->app->make(ContentDashboard::class)->alerts($user));
        $dashboard->addPanel('content.mine', fn (User $user): ?DashboardPanel => $this->app->make(ContentDashboard::class)->mine($user), 5);
        $dashboard->addPanel('content.scheduled', fn (User $user): ?DashboardPanel => $this->app->make(ContentDashboard::class)->scheduled($user), 30);

        // Its records in the REST API.
        $this->app->make(ApiResources::class)->add(ArticlesResource::class);
        $this->app->make(ApiResources::class)->add(PagesResource::class);
        $this->app->make(ApiResources::class)->add(AuthorsResource::class);

        // The first AI feature: search title, description and standfirst proposed for the editor (Settings → AI).
        $this->app->make(AiFeatures::class)->add(new AiFeatureDefinition(SeoFields::KEY, 'content.ai.feature.label', 'content.ai.feature.help', AiFeatureDefinition::QUICK, SeoFields::class, 10, 'content.ai.fields'));
        // The editing aids of the editor's AI tab, each switched on and budgeted alone.
        $features = $this->app->make(AiFeatures::class);
        $features->add(new AiFeatureDefinition(Headlines::KEY, 'content.aids.headlines.label', 'content.aids.headlines.help', AiFeatureDefinition::WRITING, Headlines::class, 11));
        $features->add(new AiFeatureDefinition(KeyPoints::KEY, 'content.aids.key_points.label', 'content.aids.key_points.help', AiFeatureDefinition::WRITING, KeyPoints::class, 12));
        $features->add(new AiFeatureDefinition(TagSuggestions::KEY, 'content.aids.tags.label', 'content.aids.tags.help', AiFeatureDefinition::QUICK, TagSuggestions::class, 13));
        $features->add(new AiFeatureDefinition(Translation::KEY, 'content.translate_ai.label', 'content.translate_ai.help', AiFeatureDefinition::WRITING, Translation::class, 15));
        $features->add(new AiFeatureDefinition(CopyEdit::KEY, 'content.aids.copy_edit.label', 'content.aids.copy_edit.help', AiFeatureDefinition::WRITING, CopyEdit::class, 14));

        // Videos, posts and maps from other services set their own cookies: they load on a click, or at once with consent.
        $this->app->make(Consent::class)->register(new ConsentPurpose('external', 'consent.purposes.external.label', 'consent.purposes.external.help', static fn (): bool => true, 30));

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->loadRoutesFrom($this->path('Routes/public.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([PublishDueCommand::class]);
        }

        $handlers = $this->app->make(SlugHandlers::class);
        $handlers->register(Article::TYPE, ArticlePage::class);
        $handlers->register(Page::TYPE, StandingPage::class);
        $handlers->register(Author::TYPE, AuthorPage::class);

        $this->app->make(TermUsages::class)->register(ContentUsage::class);
        $this->app->make(MediaUsages::class)->register(ContentUsage::class);

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
            key: 'content:publish-due',
            command: 'content:publish-due',
            cron: '* * * * *',
            group: 'content.scheduler.group',
            label: 'content.scheduler.publish_due.label',
            help: 'content.scheduler.publish_due.help',
        ));

        $menu = $this->app->make(AdminMenu::class);
        $menu->add(new MenuItem(label: 'content.menu.articles', route: 'admin.content.articles.index', icon: 'news', active: 'admin.content.articles.*', order: 10, permissions: [Permission::ContentCreate->value], group: MenuGroup::Newsroom));
        $menu->add(new MenuItem(label: 'content.menu.legal', route: 'admin.content.legal.index', icon: 'archive', active: 'admin.content.legal.*', order: 80, permissions: [Permission::LegalManage->value], group: MenuGroup::Newsroom));
        $menu->add(new MenuItem(label: 'content.menu.authors', route: 'admin.content.authors.index', icon: 'user-edit', active: 'admin.content.authors.*', order: 60, permissions: [Permission::AuthorsManage->value], group: MenuGroup::Site));
        $menu->add(new MenuItem(label: 'content.menu.pages', route: 'admin.content.pages.index', icon: 'file-text', active: 'admin.content.pages.*', order: 50, permissions: [Permission::PagesManage->value], group: MenuGroup::Site));

        // "Listen to this story": the TextToSpeech integration being on is the switch.
        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::TextToSpeech, DemoSpeaker::KEY, 'Demo', DemoSpeaker::class, demo: true));

        foreach (LaravelAiSpeaker::PROVIDERS as $key => $name) {
            $drivers->register(new DriverDefinition(DriverFamily::TextToSpeech, $key, $name, LaravelAiSpeaker::class, [
                CredentialField::secret('api_key', 'content.listen.integration.api_key'),
                CredentialField::text('model', 'content.listen.integration.model', required: false, help: 'content.listen.integration.model_help'),
                CredentialField::text('voice', 'content.listen.integration.voice', required: false, help: 'content.listen.integration.voice_help'),
            ]));
        }

        Event::listen([ArticlePublished::class, ArticleEdited::class, ArticleCorrected::class], static function (ArticlePublished|ArticleEdited|ArticleCorrected $event): void {
            if (resolve(Drivers::class)->default(DriverFamily::TextToSpeech) !== null) {
                dispatch(new NarrateStory($event->articleId));
            }
        });
    }
}
