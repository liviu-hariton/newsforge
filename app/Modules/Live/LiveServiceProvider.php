<?php

declare(strict_types=1);

namespace App\Modules\Live;

use App\Models\User;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Live\Contracts\LiveCoverage;
use App\Modules\Live\Dashboard\LiveDashboard;
use App\Modules\Live\Library\DatabaseLiveCoverage;
use App\Modules\Live\Panels\LivePanel;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Dashboard;
use Override;

/**
 * Live coverage (PLAN › Live coverage): posts that reach open pages over
 * Reverb (or a 20 s poll), a summary, key moments, LiveBlogPosting markup.
 */
final class LiveServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(LiveCoverage::class, DatabaseLiveCoverage::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addAlerts('live.running', fn (User $user): array => $this->app->make(LiveDashboard::class)->alerts($user));

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->app->make(EditorPanels::class)->add(LivePanel::class);
    }
}
