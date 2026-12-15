<?php

declare(strict_types=1);

use App\Modules\Engagement\Http\Controllers\QuestionController;
use App\Modules\Engagement\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(static function (): void {
    Route::post('polls/{poll}/vote', VoteController::class)->whereNumber('poll')->middleware('throttle:20,1')->name('polls.vote');

    // Reader questions: one page per language word, with and without the edition prefix.
    $locales = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

    foreach (['intrebari' => 'questions', 'questions' => 'questions.alias'] as $word => $name) {
        Route::get($word, [QuestionController::class, 'show'])->name($name);
        Route::post($word, [QuestionController::class, 'store'])->middleware('throttle:5,10')->name($name === 'questions' ? 'questions.store' : 'questions.alias.store');
        Route::get('{edition}/'.$word, [QuestionController::class, 'show'])->where('edition', $locales)->name($name.'.edition');
        Route::post('{edition}/'.$word, [QuestionController::class, 'store'])->where('edition', $locales)->middleware('throttle:5,10')->name($name.'.edition.store');
    }
});
