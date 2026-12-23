<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Listings\Http\Controllers\Admin\CategoryController;
use App\Modules\Listings\Http\Controllers\Admin\ListingController;
use App\Modules\Listings\Http\Controllers\Admin\PlanController;
use App\Modules\Listings\Http\Controllers\Admin\ReportsController;
use App\Modules\Listings\Http\Controllers\Admin\SettingsController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class])->prefix('admin/listings')->name('admin.listings.')->group(static function (): void {
    // The list and the form open to moderators and managers alike; the controller checks either right.
    Route::get('/', [ListingController::class, 'index'])->name('index');
    Route::get('{listing}', [ListingController::class, 'edit'])->whereNumber('listing')->name('edit');
    Route::put('{listing}', [ListingController::class, 'update'])->whereNumber('listing')->name('update');

    Route::middleware('can:'.Permission::ListingsManage->value)->group(static function (): void {
        Route::get('new/{type}', [ListingController::class, 'create'])->where('type', 'event|classified|job')->name('create');
        Route::post('new/{type}', [ListingController::class, 'store'])->where('type', 'event|classified|job')->name('store');
        Route::get('categories', [CategoryController::class, 'index'])->name('categories');
        Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::resource('plans', PlanController::class)->except('show')->parameters(['plans' => 'listingPlan'])->names('plans');
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('can:'.Permission::ListingsModerate->value)->group(static function (): void {
        Route::post('{listing}/approve', [ListingController::class, 'approve'])->whereNumber('listing')->name('approve');
        Route::post('{listing}/reject', [ListingController::class, 'reject'])->whereNumber('listing')->name('reject');
        Route::post('{listing}/remove', [ListingController::class, 'remove'])->whereNumber('listing')->name('remove');
        Route::post('{listing}/restore', [ListingController::class, 'restore'])->whereNumber('listing')->name('restore');
        Route::post('{listing}/feature', [ListingController::class, 'feature'])->whereNumber('listing')->name('feature');
        Route::get('reports', [ReportsController::class, 'index'])->name('reports');
        Route::post('reports/{report}', [ReportsController::class, 'decide'])->name('reports.decide');
    });
});
