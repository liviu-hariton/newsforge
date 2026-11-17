<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Trust\Http\Controllers\OwnershipController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::TrustManage->value])
    ->prefix('admin/trust/ownership')
    ->name('admin.trust.ownership.')
    ->controller(OwnershipController::class)
    ->group(static function (): void {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
    });
