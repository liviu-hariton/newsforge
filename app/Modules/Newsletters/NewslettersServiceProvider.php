<?php

declare(strict_types=1);

namespace App\Modules\Newsletters;

use App\Enums\Permission;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\ModuleServiceProvider;
use App\Modules\Newsletters\Console\SendNewslettersCommand;
use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Contracts\NewsletterPages;
use App\Modules\Newsletters\Esp\DemoEsp;
use App\Modules\Newsletters\Esp\LaravelMailEsp;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\Links;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Newsletters (PLAN › Newsletters): lists per edition, double opt-in,
 * issues and digests, sent through the newsroom's e-mail provider.
 */
final class NewslettersServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(NewsletterPages::class, Links::class);

        // The newsroom's default e-mail provider from Settings → Integrations; Laravel's mailer (.env) when none is on.
        $this->app->bind(static function (Application $app): EmailServiceProvider {
            $drivers = $app->make(Drivers::class);
            $default = $drivers->default(DriverFamily::Mail);

            return $default instanceof DriverDefinition ? $drivers->make(DriverFamily::Mail, $default->key, EmailServiceProvider::class) : new LaravelMailEsp;
        });
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Mail, 'laravel', 'Laravel Mail (SMTP, Amazon SES…)', LaravelMailEsp::class));
        $drivers->register(new DriverDefinition(DriverFamily::Mail, 'demo', 'Demo', DemoEsp::class, demo: true));

        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'newsletters.admin.menu', route: 'admin.newsletters.issues.index', icon: 'mail', active: 'admin.newsletters.*', order: 65, permissions: [Permission::NewslettersSend->value]));

        if ($this->app->runningInConsole()) {
            $this->commands([SendNewslettersCommand::class]);
        }

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('newsletters:send', 'newsletters:send', '* * * * *', 'newsletters.scheduler.group', 'newsletters.scheduler.send.label', 'newsletters.scheduler.send.help'));

        // A reader's erased account takes the subscriptions it made with it, and those of its address
        // only when the account had proved the address (else it could erase someone else's).
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            Subscription::query()->where('reader_id', $event->readerId)->when($event->verified, static fn (Builder $q): Builder => $q->orWhere('email', $event->email))->delete();
        });
    }
}
