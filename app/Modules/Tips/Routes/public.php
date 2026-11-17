<?php

declare(strict_types=1);

use App\Modules\Tips\Http\Controllers\TipFormController;
use Illuminate\Support\Facades\Route;

/*
| Outside the web group on purpose: no session, no cookie, no CSRF token, so
| nothing records who sent a tip. Bindings are not needed.
*/
Route::controller(TipFormController::class)->group(static function (): void {
    foreach (['ponturi', 'tips'] as $word) {
        Route::get($word, 'show')->name($word === 'ponturi' ? 'tips' : 'tips.alias');
        Route::post($word, 'store')->name($word === 'ponturi' ? 'tips.store' : 'tips.alias.store');
    }

    $locales = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';
    Route::get('{edition}/{word}', 'show')->where(['edition' => $locales, 'word' => 'ponturi|tips'])->name('tips.edition');
    Route::post('{edition}/{word}', 'store')->where(['edition' => $locales, 'word' => 'ponturi|tips'])->name('tips.edition.store');
});
