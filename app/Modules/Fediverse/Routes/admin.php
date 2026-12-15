<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Fediverse\Http\Controllers\Admin\SettingsController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SettingsManage->value])->prefix('admin/settings/fediverse')->name('admin.settings.fediverse.')->controller(SettingsController::class)->group(static function (): void {
    Route::get('/', 'edit')->name('edit');
    Route::put('/', 'update')->name('update');
});
