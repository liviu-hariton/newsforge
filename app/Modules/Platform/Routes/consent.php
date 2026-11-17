<?php

declare(strict_types=1);

use App\Modules\Platform\Http\Controllers\ConsentController;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware('web')->group(static function () use ($editions): void {
    Route::post('consent', [ConsentController::class, 'store'])->middleware('throttle:30,1')->name('consent.store');

    foreach (['cookie-uri' => 'ro', 'cookies' => 'en'] as $path => $language) {
        Route::get($path, [ConsentController::class, 'show'])->name('consent.'.$language);
        Route::get('{edition}/'.$path, [ConsentController::class, 'show'])->where('edition', $editions)->name('consent.'.$language.'.edition');
    }
});
