<?php

declare(strict_types=1);

use App\Modules\Api\Http\Controllers\ReferenceController;
use App\Modules\Api\Http\Controllers\ResourceController;
use App\Modules\Api\Http\Middleware\AuthenticateApiKey;
use Illuminate\Support\Facades\Route;

/*
| The REST API: stateless, bearer keys only (no session, no CSRF). The
| reference (OpenAPI, Postman) is public: it says what the API does, not
| what the newsroom holds.
*/
Route::prefix('api/v1')->name('api.v1.')->middleware(['api', 'throttle:api-ip'])->group(static function (): void {
    Route::get('openapi.json', [ReferenceController::class, 'openApi'])->name('openapi');
    Route::get('postman.json', [ReferenceController::class, 'postman'])->name('postman');

    Route::middleware([AuthenticateApiKey::class, 'throttle:api-key'])->group(static function (): void {
        $path = '[a-z][a-z0-9-]*';
        Route::get('{path}', [ResourceController::class, 'index'])->where('path', $path)->name('index');
        Route::post('{path}', [ResourceController::class, 'store'])->where('path', $path)->name('store');
        Route::get('{path}/{id}', [ResourceController::class, 'show'])->where(['path' => $path, 'id' => '[0-9]+'])->name('show');
        Route::patch('{path}/{id}', [ResourceController::class, 'update'])->where(['path' => $path, 'id' => '[0-9]+'])->name('update');
    });
});
