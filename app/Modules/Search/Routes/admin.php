<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Search\Http\Controllers\SearchSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SettingsManage->value])
    ->prefix('admin/settings/search')
    ->name('admin.settings.search.')
    ->controller(SearchSettingsController::class)
    ->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'update')->name('update');
        Route::post('test', 'test')->middleware('throttle:10,1')->name('test');
        Route::post('rebuild', 'rebuild')->middleware('throttle:5,1')->name('rebuild');
    });
