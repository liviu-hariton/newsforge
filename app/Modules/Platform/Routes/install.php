<?php

declare(strict_types=1);

use App\Modules\Platform\Http\Controllers\InstallController;
use App\Modules\Platform\Http\Middleware\InstallerOpen;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', InstallerOpen::class])
    ->prefix('install')
    ->name('install.')
    ->controller(InstallController::class)
    ->group(static function (): void {
        Route::get('/', 'welcome')->name('welcome');
        Route::post('/token', 'token')->middleware('throttle:10,1')->name('token');
        Route::get('/environment', 'environment')->name('environment');
        Route::get('/database', 'database')->name('database');
        Route::post('/database', 'migrate')->name('migrate');
        Route::get('/owner', 'owner')->name('owner');
        Route::post('/owner', 'finish')->name('finish');
    });
