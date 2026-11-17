<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Live\Http\Controllers\ConsoleController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::LivePost->value])
    ->prefix('admin/live/{story}')->whereNumber('story')
    ->name('admin.live.')
    ->controller(ConsoleController::class)
    ->group(static function (): void {
        Route::get('/', 'show')->name('console');
        Route::post('start', 'start')->name('start');
        Route::post('end', 'end')->name('end');
        Route::post('summary', 'summary')->name('summary');
        Route::post('posts', 'post')->middleware('throttle:60,1')->name('posts.store');
        Route::put('posts/{post}', 'update')->name('posts.update');
        Route::delete('posts/{post}', 'destroy')->name('posts.destroy');
    });
