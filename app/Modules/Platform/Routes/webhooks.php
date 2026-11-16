<?php

declare(strict_types=1);

use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| Calls from outside services (payment processors, email providers, wire services). Outside the
| web group: no session, no CSRF token; each driver verifies its own signature.
*/
Route::post('webhooks/{family}/{driver}', WebhookController::class)
    ->where(['family' => DriverFamily::pattern(), 'driver' => '[a-z0-9_\-]+'])
    ->middleware('throttle:240,1')
    ->name('webhooks');
