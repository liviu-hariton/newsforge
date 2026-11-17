<?php

declare(strict_types=1);

use App\Enums\Permission;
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
