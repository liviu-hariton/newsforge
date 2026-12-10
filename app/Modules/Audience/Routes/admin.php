<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Audience\Http\Controllers\Admin\GroupController;
use App\Modules\Audience\Http\Controllers\Admin\ReaderController;
use App\Modules\Audience\Http\Controllers\Admin\SettingsController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::ReadersView->value])->prefix('admin/readers')->name('admin.readers.')->group(static function (): void {
    Route::get('/', [ReaderController::class, 'index'])->name('index');

    Route::middleware('can:'.Permission::ReadersManage->value)->group(static function (): void {
        Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
        Route::get('groups/create', [GroupController::class, 'create'])->name('groups.create');
        Route::post('groups', [GroupController::class, 'store'])->name('groups.store');
        Route::get('groups/{group}/edit', [GroupController::class, 'edit'])->name('groups.edit');
        Route::put('groups/{group}', [GroupController::class, 'update'])->name('groups.update');
        Route::post('groups/{group}/members', [GroupController::class, 'addMembers'])->name('groups.members.add');
        Route::delete('groups/{group}/members/{reader}', [GroupController::class, 'removeMember'])->name('groups.members.remove');
        Route::delete('groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');

        Route::put('{reader}/status', [ReaderController::class, 'status'])->name('status');
        Route::put('{reader}/groups', [ReaderController::class, 'groups'])->name('groups');
        Route::delete('{reader}', [ReaderController::class, 'destroy'])->middleware('password.confirm')->name('destroy');
    });

    Route::get('{reader}', [ReaderController::class, 'show'])->whereNumber('reader')->name('show');
});

// Settings → Readers: whether readers can have accounts at all.
Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SettingsManage->value])->prefix('admin/settings/readers')->name('admin.settings.readers.')->controller(SettingsController::class)->group(static function (): void {
    Route::get('/', 'edit')->name('edit');
    Route::put('/', 'update')->name('update');
});
