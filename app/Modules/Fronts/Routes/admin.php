<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Fronts\Http\Controllers\BannerController;
use App\Modules\Fronts\Http\Controllers\FrontController;
use App\Modules\Fronts\Http\Controllers\HeadlineTestController;
use App\Modules\Fronts\Http\Controllers\MenuController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

/*
| Admin → Fronts, the banner and the menus (fronts.manage).
*/
Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::FrontsManage->value])
    ->prefix('admin/fronts')
    ->name('admin.fronts.')
    ->group(static function (): void {
        Route::get('/', [FrontController::class, 'index'])->name('index');
        Route::get('stories', [FrontController::class, 'stories'])->name('stories');
        Route::get('edit/{kind}/{locale}/{target?}', [FrontController::class, 'edit'])->where(['kind' => 'home|category', 'locale' => '[a-z]{2}', 'target' => '[0-9]+'])->name('edit');
        Route::post('{front}/slots', [FrontController::class, 'addSlot'])->name('slots.store');
        Route::put('slots/{slot}', [FrontController::class, 'updateSlot'])->name('slots.update');
        Route::post('slots/{slot}/move', [FrontController::class, 'moveSlot'])->name('slots.move');
        Route::delete('slots/{slot}', [FrontController::class, 'deleteSlot'])->name('slots.destroy');
        Route::delete('{front}', [FrontController::class, 'reset'])->name('reset');

        Route::post('headline-tests/{article}', [HeadlineTestController::class, 'start'])->whereNumber('article')->name('headline-tests.start');
        Route::post('headline-tests/{test}/end', [HeadlineTestController::class, 'end'])->name('headline-tests.end');

        Route::get('banners', [BannerController::class, 'index'])->name('banners.index');
        Route::post('banners', [BannerController::class, 'store'])->name('banners.store');
        Route::post('banners/{banner}/end', [BannerController::class, 'end'])->name('banners.end');

        Route::get('menus/{location}/{locale}', [MenuController::class, 'edit'])->where(['location' => 'main|footer|utility', 'locale' => '[a-z]{2}'])->name('menus.edit');
        Route::post('menus/{location}/{locale}', [MenuController::class, 'store'])->where(['location' => 'main|footer|utility', 'locale' => '[a-z]{2}'])->name('menus.store');
        Route::put('menu-items/{menuItem}', [MenuController::class, 'update'])->name('menus.update');
        Route::post('menu-items/{menuItem}/move', [MenuController::class, 'move'])->name('menus.move');
        Route::delete('menu-items/{menuItem}', [MenuController::class, 'destroy'])->name('menus.destroy');
    });
