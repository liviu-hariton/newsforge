<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Comments\Http\Controllers\Admin\ModerationController;
use App\Modules\Comments\Http\Controllers\Admin\ReportsController;
use App\Modules\Comments\Http\Controllers\Admin\SettingsController;
use App\Modules\Comments\Http\Controllers\Admin\TransparencyController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class])->prefix('admin/comments')->name('admin.comments.')->group(static function (): void {
    Route::middleware('can:'.Permission::CommentsModerate->value)->controller(ModerationController::class)->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('{comment}/approve', 'approve')->name('approve');
        Route::post('{comment}/remove', 'remove')->name('remove');
        Route::post('{comment}/restore', 'restore')->name('restore');
        Route::post('{comment}/feature', 'feature')->name('feature');
        Route::post('{comment}/reply', 'reply')->name('reply');
        Route::post('thread', 'thread')->name('thread');
        Route::post('reader', 'reader')->name('reader');
    });

    Route::middleware('can:'.Permission::CommentsModerate->value)->group(static function (): void {
        Route::get('reports', [ReportsController::class, 'index'])->name('reports');
        Route::post('reports/{report}', [ReportsController::class, 'decide'])->name('reports.decide');
        Route::get('transparency', [TransparencyController::class, 'show'])->name('transparency');
    });

    Route::middleware('can:'.Permission::CommentsManage->value)->group(static function (): void {
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});
