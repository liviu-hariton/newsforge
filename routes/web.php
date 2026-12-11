<?php

declare(strict_types=1);

use App\Http\Controllers\DemoSignInController;
use Illuminate\Support\Facades\Route;

/*
| Public pages live in their modules' Routes/web.php (the homepage in Fronts),
| the admin in each module's Routes/admin.php.
*/

// The demo install's one-click sign-ins (404 on every other install).
Route::post('admin/demo-sign-in/{role}', DemoSignInController::class)
    ->whereIn('role', ['owner', 'reader'])
    ->middleware('throttle:20,1,demo-sign-in')
    ->name('demo.sign-in');
