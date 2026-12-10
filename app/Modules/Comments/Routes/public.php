<?php

declare(strict_types=1);

use App\Modules\Comments\Http\Controllers\AccountController;
use App\Modules\Comments\Http\Controllers\CommentController;
use App\Modules\Comments\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware('web')->group(static function () use ($editions): void {
    Route::post('comments/{article}', [CommentController::class, 'store'])->whereNumber('article')->middleware('throttle:10,1')->name('comments.store');
    Route::put('comments/edit/{comment}', [CommentController::class, 'update'])->whereNumber('comment')->middleware('throttle:10,1')->name('comments.update');
    Route::delete('comments/edit/{comment}', [CommentController::class, 'destroy'])->whereNumber('comment')->name('comments.destroy');
    Route::get('comments/report/{comment}', [ReportController::class, 'show'])->whereNumber('comment')->name('comments.report');
    Route::post('comments/report/{comment}', [ReportController::class, 'store'])->whereNumber('comment')->middleware('throttle:6,1')->name('comments.report.store');
    Route::post('comments/react/{comment}', [CommentController::class, 'react'])->whereNumber('comment')->middleware('throttle:60,1')->name('comments.react');

    foreach (['cont/comentarii' => 'ro', 'account/comments' => 'en'] as $path => $language) {
        Route::get($path, [AccountController::class, 'show'])->middleware('reader.accounts')->name('comments.account.'.$language);
        Route::get('{edition}/'.$path, [AccountController::class, 'show'])->where('edition', $editions)->middleware('reader.accounts')->name('comments.account.'.$language.'.edition');
    }
});
