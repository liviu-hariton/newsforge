<?php

declare(strict_types=1);

namespace App\Modules\Fediverse;

use App\Enums\Permission;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\Fediverse\Jobs\AnnounceStory;
use App\Modules\Fediverse\Jobs\RetractStory;
use App\Modules\Fediverse\Settings\FediverseSettings;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\SettingsSection;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * The fediverse (PLAN › ActivityPub): one account per edition that Mastodon and other servers can follow. New stories
 * go out as posts (headline, standfirst, link), unpublished ones are deleted there; nothing is read back.
 */
final class FediverseServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        $this->app->make(SettingsSections::class)->add(new SettingsSection('fediverse.settings.title', 'fediverse.settings.section_text', 'admin.settings.fediverse.edit', 'broadcast', Permission::SettingsManage->value, 42));

        Event::listen(ArticlePublished::class, static function (ArticlePublished $event): void {
            if (resolve(FediverseSettings::class)->enabled) {
                dispatch(new AnnounceStory($event->articleId));
            }
        });

        Event::listen(ArticleUnpublished::class, static function (ArticleUnpublished $event): void {
            dispatch(new RetractStory($event->articleId));
        });
    }
}
