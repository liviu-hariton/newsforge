<?php

declare(strict_types=1);

namespace App\Modules\Push;

use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Push\Contracts\BrowserAlerts;
use App\Modules\Push\Contracts\PushPage;
use App\Modules\Push\Drivers\DemoPushSender;
use App\Modules\Push\Drivers\WebPushSender;
use App\Modules\Push\Jobs\SendStoryAlerts;
use App\Modules\Push\Models\PushSubscription;
use App\Modules\Push\Support\DatabaseBrowserAlerts;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Browser alerts for readers (PLAN › Web push): breaking news from the banner, and new stories on what a signed-in
 * reader follows. Web Push with the newsroom's own VAPID keys; a browser subscribes only when its reader presses
 * the button.
 */
final class PushServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(DatabaseBrowserAlerts::class);
        $this->app->scoped(BrowserAlerts::class, DatabaseBrowserAlerts::class);
        $this->app->scoped(PushPage::class, DatabaseBrowserAlerts::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Push, WebPushSender::KEY, 'Web Push (VAPID)', WebPushSender::class));
        $drivers->register(new DriverDefinition(DriverFamily::Push, DemoPushSender::KEY, 'Demo', DemoPushSender::class, demo: true));

        Event::listen(ArticlePublished::class, static function (ArticlePublished $event): void {
            if (resolve(BrowserAlerts::class)->available()) {
                dispatch(new SendStoryAlerts($event->articleId));
            }
        });

        // An erased reader's browsers stop getting alerts about what they followed; breaking news stays, unlinked.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            PushSubscription::query()->where('reader_id', $event->readerId)->update(['reader_id' => null, 'follows' => false]);
        });
    }
}
