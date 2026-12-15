<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Media\Http\Controllers\AltTextController;
use App\Modules\Media\Http\Controllers\MediaController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

/*
| Admin → Media. Uploading and browsing need media.upload; changing or
| deleting someone else's image needs media.manage (checked in the controller).
*/
Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::MediaUpload->value])
    ->prefix('admin/media')
    ->name('admin.media.')
    ->controller(MediaController::class)
    ->group(static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('picker', 'picker')->name('picker');
        Route::get('{item}/edit', 'edit')->name('edit');
        Route::put('{item}', 'update')->name('update');
        Route::delete('{item}', 'destroy')->name('destroy');
        Route::post('{item}/alt-text', AltTextController::class)->middleware('throttle:20,1')->name('alt');
        Route::get('{item}/preview/{size?}', 'preview')->where('size', 'thumb|original|[a-z]+-[0-9]+-(webp|avif)')->name('preview');
    });
