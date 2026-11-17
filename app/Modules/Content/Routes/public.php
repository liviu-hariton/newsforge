<?php

declare(strict_types=1);

use App\Modules\Content\Public\CorrectionsController;
use Illuminate\Support\Facades\Route;

// "/corecturi" and "/corrections" in the default edition, "/en/corrections" in the others.
Route::middleware('web')->group(static function (): void {
    Route::get('corecturi', CorrectionsController::class)->name('corrections');
    Route::get('corrections', CorrectionsController::class)->name('corrections.alias');
    Route::get('{edition}/{word}', CorrectionsController::class)
        ->where(['edition' => implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none', 'word' => 'corecturi|corrections'])
        ->name('corrections.edition');
});
