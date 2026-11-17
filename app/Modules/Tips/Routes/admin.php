<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Tips\Http\Controllers\TipInboxController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::TipsRead->value])
    ->prefix('admin/tips')
    ->name('admin.tips.')
    ->controller(TipInboxController::class)
    ->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('settings', 'settings')->name('settings');
        Route::put('settings', 'saveSettings')->name('settings.save');
        Route::get('{tip}', 'show')->name('show');
        Route::get('{tip}/files/{file}', 'file')->name('file');
        Route::put('{tip}', 'update')->name('update');
        Route::delete('{tip}', 'destroy')->name('destroy');
    });
