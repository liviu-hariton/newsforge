<?php

declare(strict_types=1);

namespace App\Modules\Fronts;

use App\Modules\Fronts\Http\Controllers\HomeController;
use App\Modules\ModuleServiceProvider;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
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

        $this->app->make(SlugHandlers::class)->register(SlugHandlers::HOME, HomeController::class);
    }
}
