<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Planning\Http\Controllers\PlanningController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::PlanningView->value])
    ->prefix('admin/planning')
    ->name('admin.planning.')
    ->controller(PlanningController::class)
    ->group(static function (): void {
        Route::get('/', 'board')->name('board');
        Route::get('items/create', 'create')->name('create');
        Route::post('items', 'store')->name('store');
        Route::get('items/{planningItem}/edit', 'edit')->name('edit');
        Route::put('items/{planningItem}', 'update')->name('update');
        Route::post('items/{planningItem}/start', 'start')->name('start');
        Route::post('items/{planningItem}/spike', 'spike')->name('spike');
    });
