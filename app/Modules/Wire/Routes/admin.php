<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Wire\Http\Controllers\SourceController;
use App\Modules\Wire\Http\Controllers\WireController;
use Illuminate\Support\Facades\Route;

/*
| Admin → Wire (wire.view) and Settings → Wire sources (wire.manage).
*/
Route::middleware(['web', 'auth', RequireTwoFactor::class])->prefix('admin/wire')->name('admin.wire.')->group(static function (): void {
    Route::middleware('can:'.Permission::WireView->value)->group(static function (): void {
        Route::get('/', [WireController::class, 'index'])->name('index');
        Route::get('items/{wireItem}', [WireController::class, 'show'])->whereNumber('wireItem')->name('show');
        Route::post('items/{wireItem}/rewrite', [WireController::class, 'rewrite'])->whereNumber('wireItem')->name('rewrite');
        Route::post('items/{wireItem}/dismiss', [WireController::class, 'dismiss'])->whereNumber('wireItem')->name('dismiss');
    });

    Route::middleware('can:'.Permission::WireManage->value)->prefix('sources')->name('sources.')->controller(SourceController::class)->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{source}', 'update')->whereNumber('source')->name('update');
        Route::post('{source}/poll', 'poll')->whereNumber('source')->middleware('throttle:10,1')->name('poll');
        Route::delete('{source}', 'destroy')->whereNumber('source')->name('destroy');
    });
});
