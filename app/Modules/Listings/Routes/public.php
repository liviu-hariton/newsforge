<?php

declare(strict_types=1);

use App\Modules\Listings\Http\Controllers\AccountController;
use App\Modules\Listings\Http\Controllers\BrowseController;
use App\Modules\Listings\Http\Controllers\GuestController;
use App\Modules\Listings\Http\Controllers\MessageController;
use App\Modules\Listings\Http\Controllers\ReportController;
use App\Modules\Listings\Support\ListingPages;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware('web')->group(static function () use ($editions): void {
    foreach (ListingPages::WORDS as $language => $words) {
        foreach (['' => '', '{edition}/' => '.edition'] as $prefix => $suffix) {
            $where = $prefix === '' ? [] : ['edition' => $editions];

            foreach (['event', 'classified', 'job'] as $type) {
                $base = $prefix.$words[$type];
                Route::get($base, [BrowseController::class, 'index'])->where($where)->defaults('type', $type)->name('listings.'.$type.'.'.$language.$suffix);
                Route::get($base.'/{key}', [BrowseController::class, 'show'])->where([...$where, 'key' => '[0-9]+(-[a-z0-9-]*)?'])->defaults('type', $type)->name('listings.'.$type.'.show.'.$language.$suffix);
                Route::post($base.'/{key}/contact', [MessageController::class, 'send'])->where([...$where, 'key' => '[0-9]+(-[a-z0-9-]*)?'])->defaults('type', $type)->middleware('throttle:5,10')->name('listings.'.$type.'.contact.'.$language.$suffix);
                // Posting without an account, for the types the newsroom opens to everyone.
                Route::get($base.'/'.$words['new'], [GuestController::class, 'create'])->where($where)->defaults('type', $type)->name('listings.'.$type.'.new.'.$language.$suffix);
                Route::post($base.'/'.$words['new'], [GuestController::class, 'store'])->where($where)->defaults('type', $type)->middleware('throttle:20,60,listing-guest')->name('listings.'.$type.'.new.store.'.$language.$suffix);
            }

            Route::get($prefix.$words['event'].'/{key}.ics', [BrowseController::class, 'calendar'])->where([...$where, 'key' => '[0-9]+(-[a-z0-9-]*)?'])->defaults('type', 'event')->name('listings.event.ics.'.$language.$suffix);

            $account = $prefix.$words['account'];
            Route::get($account, [AccountController::class, 'index'])->where($where)->middleware('reader.accounts')->name('listings.account.'.$language.$suffix);
            Route::get($account.'/new/{type}', [AccountController::class, 'create'])->where([...$where, 'type' => 'event|classified|job'])->middleware('reader.accounts')->name('listings.create.'.$language.$suffix);
            Route::post($account.'/new/{type}', [AccountController::class, 'store'])->where([...$where, 'type' => 'event|classified|job'])->middleware('throttle:10,60')->middleware('reader.accounts')->name('listings.store.'.$language.$suffix);
            Route::get($account.'/{listing}/edit', [AccountController::class, 'edit'])->where([...$where, 'listing' => '[0-9]+'])->middleware('reader.accounts')->name('listings.edit.'.$language.$suffix);
            Route::put($account.'/{listing}', [AccountController::class, 'update'])->where([...$where, 'listing' => '[0-9]+'])->middleware('throttle:20,60')->middleware('reader.accounts')->name('listings.update.'.$language.$suffix);
            Route::post($account.'/{listing}/pay', [AccountController::class, 'pay'])->where([...$where, 'listing' => '[0-9]+'])->middleware('throttle:10,1')->middleware('reader.accounts')->name('listings.pay.'.$language.$suffix);
            Route::get($account.'/{listing}/renew', [AccountController::class, 'renewal'])->where([...$where, 'listing' => '[0-9]+'])->middleware('reader.accounts')->name('listings.renewal.'.$language.$suffix);
            Route::post($account.'/{listing}/renew', [AccountController::class, 'renew'])->where([...$where, 'listing' => '[0-9]+'])->middleware('throttle:10,1,listing-renew')->middleware('reader.accounts')->name('listings.renew.'.$language.$suffix);
            Route::post($account.'/{listing}/withdraw', [AccountController::class, 'withdraw'])->where([...$where, 'listing' => '[0-9]+'])->middleware('reader.accounts')->name('listings.withdraw.'.$language.$suffix);
        }
    }

    Route::get('listings/report/{listing}', [ReportController::class, 'show'])->whereNumber('listing')->name('listings.report');
    Route::post('listings/report/{listing}', [ReportController::class, 'store'])->whereNumber('listing')->middleware('throttle:6,1')->name('listings.report.store');

    // The private page of a listing sent without an account: the link in its e-mails is the proof.
    // Each limit counts on its own (the third argument): reading the page does not use up the tries to pay.
    Route::post('listings/links', [GuestController::class, 'sendLinks'])->middleware('throttle:5,10,listing-links')->name('listings.links');
    Route::prefix('listings/manage/{listing}/{hash}')->whereNumber('listing')->where(['hash' => '[a-f0-9]{64}'])->middleware('throttle:60,1,listing-manage')->group(static function (): void {
        Route::get('/', [GuestController::class, 'show'])->name('listings.manage');
        Route::put('/', [GuestController::class, 'update'])->name('listings.manage.update');
        Route::post('confirm', [GuestController::class, 'confirm'])->name('listings.manage.confirm');
        Route::get('edit', [GuestController::class, 'edit'])->name('listings.manage.edit');
        Route::post('pay', [GuestController::class, 'pay'])->middleware('throttle:10,1,listing-manage-pay')->name('listings.manage.pay');
        Route::get('renew', [GuestController::class, 'renewal'])->name('listings.manage.renewal');
        Route::post('renew', [GuestController::class, 'renew'])->middleware('throttle:10,1,listing-manage-pay')->name('listings.manage.renew');
        Route::post('withdraw', [GuestController::class, 'withdraw'])->name('listings.manage.withdraw');
        Route::get('invoice/{invoice}', [GuestController::class, 'invoice'])->whereNumber('invoice')->name('listings.manage.invoice');
    });
});
