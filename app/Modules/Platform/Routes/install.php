<?php

declare(strict_types=1);

use App\Modules\Platform\Http\Controllers\InstallController;
use App\Modules\Platform\Http\Controllers\InstallSetupController;
use App\Modules\Platform\Http\Middleware\InstallerOpen;
use App\Modules\Platform\Http\Middleware\InstallStep;
use Illuminate\Support\Facades\Route;

// Each step's own middleware sends a visitor who skipped ahead back to the first step missing.
$step = static fn (string $name): string => InstallStep::class.':'.$name;

Route::middleware(['web', InstallerOpen::class])
    ->prefix('install')
    ->name('install.')
    ->group(static function () use ($step): void {
        Route::controller(InstallController::class)->group(static function () use ($step): void {
            Route::get('/', 'welcome')->name('welcome');
            Route::post('/token', 'token')->middleware('throttle:10,1')->name('token');
            Route::get('/environment', 'environment')->name('environment');
            Route::get('/database', 'database')->name('database');
            Route::post('/database', 'migrate')->name('migrate');
            Route::get('/newsroom', 'newsroom')->middleware($step('newsroom'))->name('newsroom');
            Route::post('/newsroom', 'saveNewsroom')->middleware($step('newsroom'))->name('newsroom.save');
            Route::get('/owner', 'owner')->middleware($step('owner'))->name('owner');
            Route::post('/owner', 'saveOwner')->middleware($step('owner'))->name('owner.save');
        });

        Route::controller(InstallSetupController::class)->group(static function () use ($step): void {
            Route::get('/languages', 'languages')->middleware($step('languages'))->name('languages');
            Route::post('/languages', 'saveLanguages')->middleware($step('languages'))->name('languages.save');
            Route::get('/email', 'email')->middleware($step('email'))->name('email');
            Route::post('/email', 'saveEmail')->middleware($step('email'))->name('email.save');
            Route::post('/email/test', 'testEmail')->middleware([$step('email'), 'throttle:5,1'])->name('email.test');
            Route::get('/services', 'services')->middleware($step('services'))->name('services');
            Route::get('/ai-crawlers', 'crawlers')->middleware($step('crawlers'))->name('crawlers');
            Route::post('/ai-crawlers', 'saveCrawlers')->middleware($step('crawlers'))->name('crawlers.save');
            Route::get('/background', 'background')->middleware($step('background'))->name('background');
            Route::get('/start', 'start')->middleware($step('start'))->name('start');
            Route::post('/start', 'finish')->middleware($step('start'))->name('finish');
        });
    });
