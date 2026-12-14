<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Distribution\Http\Controllers\Admin\PartnerController;
use App\Modules\Distribution\Http\Controllers\SeoSettingsController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SettingsManage->value])
    ->prefix('admin/settings/seo')
    ->name('admin.settings.seo.')
    ->controller(SeoSettingsController::class)
    ->group(static function (): void {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
    });

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SyndicationManage->value])
    ->prefix('admin/settings/syndication')
    ->name('admin.syndication.')
    ->controller(PartnerController::class)
    ->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('{partner}', 'update')->whereNumber('partner')->name('update');
        Route::post('{partner}/key', 'key')->whereNumber('partner')->name('key');
        Route::delete('{partner}', 'destroy')->whereNumber('partner')->name('destroy');
    });
