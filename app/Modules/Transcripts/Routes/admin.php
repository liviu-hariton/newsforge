<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Transcripts\Http\Controllers\Admin\TranscriptController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::TranscriptsUse->value])->prefix('admin/transcripts')->name('admin.transcripts.')->controller(TranscriptController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:20,60')->name('store');
    Route::get('{transcript}', 'show')->whereNumber('transcript')->name('show');
    Route::get('{transcript}/audio', 'audio')->whereNumber('transcript')->name('audio');
    Route::put('{transcript}', 'update')->whereNumber('transcript')->name('update');
    Route::post('{transcript}/retry', 'retry')->whereNumber('transcript')->middleware('throttle:20,60')->name('retry');
    Route::delete('{transcript}', 'destroy')->whereNumber('transcript')->name('destroy');
});
