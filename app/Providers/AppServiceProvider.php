<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\View\Composers\PublicChrome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Tabler styles Bootstrap's pagination markup.
        Paginator::useBootstrapFive();

        // N+1 queries fail loudly in development and tests (PLAN › Conventions).
        Model::preventLazyLoading(! $this->app->isProduction());

        // Header and footer of the public site.
        View::composer('components.layouts.public', PublicChrome::class);

        // `composer dev` also runs the scheduler, so scheduled tasks tick locally.
        DevCommands::artisan('schedule:work', 'scheduler');

        // The public demo is rebuilt from scratch every night (PLAN › Scheduled tasks).
        if (config('newsforge.demo.install') === true) {
            $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition(
                key: 'newsforge:demo-reset',
                command: 'newsforge:demo --reset',
                cron: '0 3 * * *',
                group: 'demo.scheduler.group',
                label: 'demo.scheduler.reset.label',
                help: 'demo.scheduler.reset.help',
            ));
        }
    }
}
