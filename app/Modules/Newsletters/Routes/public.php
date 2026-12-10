<?php

declare(strict_types=1);

use App\Modules\Newsletters\Http\Controllers\AccountController;
use App\Modules\Newsletters\Http\Controllers\PublicController;
use App\Modules\Newsletters\Support\Links;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware('web')->group(static function () use ($editions): void {
    foreach (Links::WORDS as $language => $words) {
        foreach (['' => '', '{edition}/' => '.edition'] as $prefix => $suffix) {
            $where = $prefix === '' ? [] : ['edition' => $editions];
            Route::get($prefix.$words['page'], [PublicController::class, 'show'])->where($where)->name('newsletters.page.'.$language.$suffix);
            Route::post($prefix.$words['page'], [PublicController::class, 'subscribe'])->where($where)->middleware('throttle:10,1')->name('newsletters.subscribe.'.$language.$suffix);
            Route::get($prefix.$words['account'].'/'.$words['page'], [AccountController::class, 'show'])->where($where)->middleware('reader.accounts')->name('newsletters.account.'.$language.$suffix);
            Route::put($prefix.$words['account'].'/'.$words['page'], [AccountController::class, 'update'])->where($where)->middleware('reader.accounts')->name('newsletters.account.update.'.$language.$suffix);
        }

        Route::get($words['page'].'/'.$words['confirm'], [PublicController::class, 'confirm'])->middleware('throttle:30,1')->name('newsletters.confirm.'.$language);
    }
});

/*
| Unsubscribing: outside the web group, so mail programs can post the
| one-click unsubscribe (RFC 8058) without a session or a CSRF token.
*/
Route::middleware('throttle:60,1')->group(static function (): void {
    Route::get('newsletters/unsubscribe/{id}/{hash}', [PublicController::class, 'showUnsubscribe'])->where(['id' => '[0-9]+', 'hash' => '[a-f0-9]{64}'])->name('newsletters.unsubscribe');
    Route::post('newsletters/unsubscribe/{id}/{hash}', [PublicController::class, 'unsubscribe'])->where(['id' => '[0-9]+', 'hash' => '[a-f0-9]{64}'])->name('newsletters.unsubscribe.post');
});
