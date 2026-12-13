<?php

declare(strict_types=1);

namespace App\Modules\Api;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Api\Console\PruneDeliveriesCommand;
use App\Modules\Api\Contracts\ApiResources;
use App\Modules\Api\Dashboard\ApiDashboard;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Http\Middleware\AuthenticateApiKey;
use App\Modules\Api\Support\ResourceRegistry;
use App\Modules\Api\Webhooks\ArticleEvents;
use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Override;

/**
 * The REST API (PLAN › Target stack: REST /api/v1, Sanctum, generated
 * OpenAPI and Postman, signed webhooks). Modules add their resources through
 * ApiResources; keys are made in Settings → API and webhooks, by people who
 * may manage them, and act as their creator.
 */
final class ApiServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(ApiResources::class, ResourceRegistry::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addAlerts('api.webhooks', fn (User $user): array => $this->app->make(ApiDashboard::class)->alerts($user));

        $this->loadRoutesFrom($this->path('Routes/api.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([PruneDeliveriesCommand::class]);
        }

        RateLimiter::for('api-key', static function (Request $request): Limit {
            $caller = $request->attributes->get(AuthenticateApiKey::CALLER);

            return Limit::perMinute(max(1, config()->integer('newsforge.api.per_minute')))->by('api-key:'.($caller instanceof ApiCaller ? $caller->keyId : (string) $request->ip()));
        });
        RateLimiter::for('api-ip', static fn (Request $request): Limit => Limit::perMinute(max(1, config()->integer('newsforge.api.per_minute_per_ip')))->by('api-ip:'.$request->ip()));

        // Stories published, edited, corrected or taken down: told to the endpoints that listen.
        Event::listen([ArticlePublished::class, ArticleEdited::class, ArticleCorrected::class, ArticleUnpublished::class], static function (ArticlePublished|ArticleEdited|ArticleCorrected|ArticleUnpublished $event): void {
            resolve(ArticleEvents::class)->handle($event);
        });

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('api:prune-deliveries', 'api:prune-deliveries', '40 3 * * *', 'api.scheduler.group', 'api.scheduler.prune.label', 'api.scheduler.prune.help'));
        $this->app->make(SettingsSections::class)->add(new SettingsSection('api.admin.title', 'api.admin.section_text', 'admin.api.index', 'api', Permission::ApiManage->value, 96));
    }
}
