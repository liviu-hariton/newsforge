<?php

declare(strict_types=1);

namespace App\Modules\Social;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Social\Actions\QueueSocialPost;
use App\Modules\Social\Actions\TakeDownSocialPosts;
use App\Modules\Social\Drivers\BlueskyNetwork;
use App\Modules\Social\Drivers\DemoNetwork;
use App\Modules\Social\Drivers\FacebookPageNetwork;
use App\Modules\Social\Drivers\Fields;
use App\Modules\Social\Drivers\MastodonNetwork;
use App\Modules\Social\Drivers\XNetwork;
use App\Modules\Social\Panels\SocialPanel;
use App\Modules\Social\Support\SocialAccounts;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Social posting (PLAN › Social posting): the newsroom's own accounts on Mastodon, Bluesky, a Facebook Page and X.
 * New stories go out by themselves where an account says so, or by Post now in the story editor; an unpublished
 * story's posts come down again.
 */
final class SocialServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Social, MastodonNetwork::KEY, 'Mastodon', MastodonNetwork::class, Fields::with([
            CredentialField::text('server', 'social.integration.server', help: 'social.integration.server_help'),
            CredentialField::secret('access_token', 'social.integration.access_token', help: 'social.integration.mastodon_token_help'),
        ])));
        $drivers->register(new DriverDefinition(DriverFamily::Social, BlueskyNetwork::KEY, 'Bluesky', BlueskyNetwork::class, Fields::with([
            CredentialField::text('handle', 'social.integration.handle', help: 'social.integration.handle_help'),
            CredentialField::secret('app_password', 'social.integration.app_password', help: 'social.integration.app_password_help'),
            CredentialField::text('service', 'social.integration.service', required: false, help: 'social.integration.service_help'),
        ])));
        $drivers->register(new DriverDefinition(DriverFamily::Social, FacebookPageNetwork::KEY, 'Facebook Page', FacebookPageNetwork::class, Fields::with([
            CredentialField::text('page_id', 'social.integration.page_id'),
            CredentialField::secret('page_token', 'social.integration.page_token', help: 'social.integration.page_token_help'),
        ])));
        $drivers->register(new DriverDefinition(DriverFamily::Social, XNetwork::KEY, 'X', XNetwork::class, Fields::with([
            CredentialField::secret('api_key', 'social.integration.api_key'),
            CredentialField::secret('api_secret', 'social.integration.api_secret'),
            CredentialField::secret('access_token', 'social.integration.access_token'),
            CredentialField::secret('access_secret', 'social.integration.access_secret', help: 'social.integration.x_help'),
        ])));
        $drivers->register(new DriverDefinition(DriverFamily::Social, DemoNetwork::KEY, 'Demo', DemoNetwork::class, Fields::with([]), demo: true));

        $this->app->make(EditorPanels::class)->add(SocialPanel::class);

        Event::listen(ArticlePublished::class, static function (ArticlePublished $event): void {
            $accounts = resolve(SocialAccounts::class);
            $article = $accounts->all() !== [] ? resolve(Articles::class)->find($event->articleId) : null;

            if ($article === null) {
                return;
            }

            foreach ($accounts->all() as $account) {
                if ($accounts->postsAutomatically($account->key, $article->locale)) {
                    resolve(QueueSocialPost::class)->handle($article->id, $account->key, $article->headline);
                }
            }
        });

        Event::listen(ArticleUnpublished::class, static function (ArticleUnpublished $event): void {
            resolve(TakeDownSocialPosts::class)->handle($event->articleId);
        });
    }
}
