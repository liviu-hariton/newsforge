<?php

declare(strict_types=1);

namespace App\Modules\Fronts;

use App\Modules\ModuleServiceProvider;
use Override;

/**
 * Homepage and section fronts, slots, rules and the breaking banner.
 */
final class FrontsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/web.php'));
    }
}
