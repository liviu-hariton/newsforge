<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Newsletters\Http\Controllers\Admin\IssueController;
use App\Modules\Newsletters\Http\Controllers\Admin\ListController;
use App\Modules\Newsletters\Http\Controllers\Admin\SubscriberController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::NewslettersManage->value])->prefix('admin/newsletters')->name('admin.newsletters.')->group(static function (): void {
    Route::resource('lists', ListController::class)->except('show')->names('lists');
    Route::get('lists/{list}/subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
    Route::post('lists/{list}/subscribers', [SubscriberController::class, 'invite'])->middleware('throttle:10,1')->name('subscribers.invite');
    Route::get('lists/{list}/subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
    Route::delete('lists/{list}/subscribers/{subscription}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
});

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::NewslettersSend->value])->prefix('admin/newsletters/issues')->name('admin.newsletters.issues.')->controller(IssueController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('{issue}/edit', 'edit')->name('edit');
    Route::put('{issue}', 'update')->name('update');
    Route::get('{issue}/preview', 'preview')->name('preview');
    Route::post('{issue}/test', 'test')->middleware('throttle:10,1')->name('test');
    Route::post('{issue}/schedule', 'schedule')->name('schedule');
    Route::post('{issue}/unschedule', 'unschedule')->name('unschedule');
    Route::delete('{issue}', 'destroy')->name('destroy');
});
