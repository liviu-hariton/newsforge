<?php

declare(strict_types=1);

use App\Modules\Push\Http\Controllers\ServiceWorkerController;
use App\Modules\Push\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(static function (): void {
    // Under /push/, not at the root: the worker only shows alerts, so it needs no pages in its scope (and a path
    // without .js is never taken for a static file by the web server).
    Route::get('push/worker', ServiceWorkerController::class)->name('push.worker');
    Route::post('push/subscribe', [SubscriptionController::class, 'store'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::post('push/unsubscribe', [SubscriptionController::class, 'destroy'])->middleware('throttle:20,1')->name('push.unsubscribe');
});
