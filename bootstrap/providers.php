<?php

declare(strict_types=1);

use App\Modules\Modules;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Website\WebsiteServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    HorizonServiceProvider::class,
    ...Modules::PROVIDERS,
    WebsiteServiceProvider::class,
];
