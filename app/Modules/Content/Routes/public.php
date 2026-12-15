<?php

declare(strict_types=1);

use App\Modules\Content\Public\ArticleAudioController;
use App\Modules\Content\Public\CorrectionsController;
use Illuminate\Support\Facades\Route;

// "/corecturi" and "/corrections" in the default edition, "/en/corrections" in the others.
// Each word is its own URI: a shared "{edition}/{word}" would be replaced by Search's and Tips' routes of the same URI.
Route::middleware('web')->group(static function (): void {
    $locales = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

    // "Listen to this story": the audio, behind the same access policy as the text.
    // No .mp3 ending: the web server would look for a static file. The file name goes in Content-Disposition.
    Route::get('audio/{article}', ArticleAudioController::class)->whereNumber('article')->middleware('throttle:120,1')->name('content.audio');

    Route::get('corecturi', CorrectionsController::class)->name('corrections');
    Route::get('corrections', CorrectionsController::class)->name('corrections.alias');
    Route::get('{edition}/corecturi', CorrectionsController::class)->where('edition', $locales)->name('corrections.edition');
    Route::get('{edition}/corrections', CorrectionsController::class)->where('edition', $locales)->name('corrections.edition.alias');
});
