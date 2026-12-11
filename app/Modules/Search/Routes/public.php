<?php

declare(strict_types=1);

use App\Modules\Search\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// "/cautare" and "/search" in the default edition, "/en/search" (or "/en/cautare") in the others.
// Each word is its own URI: a shared "{edition}/{word}" would be replaced by Tips' route of the same URI.
Route::middleware(['web', 'throttle:search'])->group(static function (): void {
    $locales = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

    Route::get('cautare', SearchController::class)->name('search');
    Route::get('search', SearchController::class)->name('search.alias');
    Route::get('{edition}/cautare', SearchController::class)->where('edition', $locales)->name('search.edition');
    Route::get('{edition}/search', SearchController::class)->where('edition', $locales)->name('search.edition.alias');
});
