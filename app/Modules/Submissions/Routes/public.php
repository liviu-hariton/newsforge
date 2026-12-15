<?php

declare(strict_types=1);

use App\Modules\Submissions\Http\Controllers\SubmissionController;
use App\Modules\Submissions\Support\SubmissionPages;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware(['web', 'reader.accounts'])->controller(SubmissionController::class)->group(static function () use ($editions): void {
    foreach (SubmissionPages::WORDS as $language => $words) {
        foreach (['' => '', '{edition}/' => '.edition'] as $prefix => $suffix) {
            $where = $prefix === '' ? [] : ['edition' => $editions];
            Route::get($prefix.$words['form'], 'form')->where($where)->name('submissions.form.'.$language.$suffix);
            Route::post($prefix.$words['form'], 'store')->where($where)->middleware('throttle:5,60')->name('submissions.store.'.$language.$suffix);
            Route::get($prefix.$words['account'], 'account')->where($where)->name('submissions.account.'.$language.$suffix);
        }
    }
});
