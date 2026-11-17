<?php

declare(strict_types=1);

use App\Modules\Search\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// "/cautare" and "/search" in the default edition, "/en/search" (or "/en/cautare") in the others.
Route::middleware(['web', 'throttle:search'])->group(static function (): void {
    Route::get('cautare', SearchController::class)->name('search');
    Route::get('search', SearchController::class)->name('search.alias');
    Route::get('{edition}/{word}', SearchController::class)->where(['edition' => implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none', 'word' => 'cautare|search'])->name('search.edition');
});
