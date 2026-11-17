<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Editorial\Http\Controllers\DeskController;
use App\Modules\Editorial\Http\Controllers\LockController;
use App\Modules\Editorial\Http\Controllers\StoryWorkflowController;
use App\Modules\Editorial\Http\Controllers\WorkflowController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class])->prefix('admin')->name('admin.')->group(static function (): void {
    Route::prefix('editorial/stories/{story}')->whereNumber('story')->name('editorial.stories.')->controller(StoryWorkflowController::class)
        ->middleware('can:'.Permission::ContentCreate->value)
        ->group(static function (): void {
            Route::post('move', 'move')->name('move');
            Route::post('checks/{check}/sign', 'sign')->name('sign');
            Route::post('checks/{check}/withdraw', 'withdraw')->name('withdraw');
            Route::post('desk', 'desk')->name('desk');
            Route::post('notes', 'note')->name('notes.store');
            Route::post('notes/{note}/resolve', 'resolve')->name('notes.resolve');
        });

    Route::prefix('editorial/stories/{story}/lock')->whereNumber('story')->name('editorial.stories.lock.')->controller(LockController::class)
        ->middleware(['can:'.Permission::ContentCreate->value, 'throttle:120,1'])
        ->group(static function (): void {
            Route::post('/', 'beat')->name('beat');
            Route::post('take-over', 'takeOver')->name('take-over');
            Route::post('release', 'release')->name('release');
        });

    Route::middleware('can:'.Permission::DesksManage->value)->group(static function (): void {
        Route::resource('editorial/desks', DeskController::class)->except(['show', 'destroy'])->names('editorial.desks');
        Route::get('editorial/workflows/{workflow}', [WorkflowController::class, 'edit'])->name('editorial.workflows.edit');
        Route::put('editorial/workflows/{workflow}', [WorkflowController::class, 'update'])->name('editorial.workflows.update');
    });
});
