<?php

declare(strict_types=1);

use App\Enums\Permission;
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
