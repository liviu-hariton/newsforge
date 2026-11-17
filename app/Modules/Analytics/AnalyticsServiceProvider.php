<?php

declare(strict_types=1);

namespace App\Modules\Analytics;

use App\Modules\Analytics\Contracts\MostRead;
use App\Modules\Analytics\Library\NoCounts;
use App\Modules\ModuleServiceProvider;
use Override;

/**
 * Page counts, most read, author and section reports, exports.
 */
final class AnalyticsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(MostRead::class, NoCounts::class);
    }
}
