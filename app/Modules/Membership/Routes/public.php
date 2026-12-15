<?php

declare(strict_types=1);

use App\Modules\Membership\Http\Controllers\AccountController;
use App\Modules\Membership\Http\Controllers\DonateController;
use App\Modules\Membership\Http\Controllers\DonationController;
use App\Modules\Membership\Http\Controllers\GiftController;
use App\Modules\Membership\Http\Controllers\GroupJoinController;
use App\Modules\Membership\Http\Controllers\JoinController;
use App\Modules\Membership\Support\MembershipPages;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware('web')->group(static function () use ($editions): void {
    foreach (MembershipPages::WORDS as $language => $words) {
        foreach (['' => '', '{edition}/' => '.edition'] as $prefix => $suffix) {
            $where = $prefix === '' ? [] : ['edition' => $editions];
            // Memberships live in reader accounts: none of these exists while accounts are off.
            Route::middleware('reader.accounts')->group(static function () use ($prefix, $suffix, $where, $words, $language): void {
                Route::get($prefix.$words['plans'], [JoinController::class, 'plans'])->where($where)->name('membership.plans.'.$language.$suffix);
                Route::post($prefix.$words['plans'], [JoinController::class, 'join'])->where($where)->middleware('throttle:10,1')->name('membership.join.'.$language.$suffix);
                Route::get($prefix.$words['thanks'], [JoinController::class, 'thanks'])->where($where)->name('membership.thanks.'.$language.$suffix);
                Route::get($prefix.$words['account'], [AccountController::class, 'show'])->where($where)->name('membership.account.'.$language.$suffix);
                Route::post($prefix.$words['account'].'/cancel', [AccountController::class, 'cancel'])->where($where)->name('membership.cancel.'.$language.$suffix);
                Route::post($prefix.$words['account'].'/resume', [AccountController::class, 'resume'])->where($where)->name('membership.resume.'.$language.$suffix);
                Route::post($prefix.$words['account'].'/pay', [AccountController::class, 'pay'])->where($where)->middleware('throttle:10,1')->name('membership.pay.'.$language.$suffix);
                Route::post($prefix.$words['account'].'/card', [AccountController::class, 'forgetCard'])->where($where)->name('membership.card.'.$language.$suffix);
                Route::post($prefix.$words['account'].'/donation/{donation}/cancel', [DonateController::class, 'cancel'])->where([...$where, 'donation' => '[0-9]+'])->name('membership.donation.cancel.'.$language.$suffix);
                Route::get($prefix.$words['account'].'/invoice/{invoice}', [AccountController::class, 'invoice'])->where([...$where, 'invoice' => '[0-9]+'])->middleware('throttle:30,1')->name('membership.invoice.'.$language.$suffix);
            });
            Route::get($prefix.$words['donate'], [DonateController::class, 'show'])->where($where)->name('membership.donate.'.$language.$suffix);
            Route::post($prefix.$words['donate'], [DonateController::class, 'give'])->where($where)->middleware('throttle:10,1')->name('membership.give.'.$language.$suffix);
            Route::get($prefix.$words['donated'], [DonateController::class, 'thanks'])->where($where)->name('membership.donated.'.$language.$suffix);
            Route::get($prefix.$words['supporters'], [DonateController::class, 'supporters'])->where($where)->name('membership.supporters.'.$language.$suffix);
        }
    }
});

// A monthly gift given without an account: its own page from the link in its e-mails, and a new link on request.
// Their own throttle counters (the prefix), so the rest of the site does not use them up.
Route::middleware('web')->group(static function (): void {
    Route::get('donations/{donation}/{hash}', [DonationController::class, 'show'])->where(['donation' => '[0-9]+', 'hash' => '[a-f0-9]{64}'])->middleware('throttle:30,1,donation')->name('membership.donation.manage');
    Route::post('donations/{donation}/{hash}', [DonationController::class, 'stop'])->where(['donation' => '[0-9]+', 'hash' => '[a-f0-9]{64}'])->middleware('throttle:30,1,donation')->name('membership.donation.stop');
    Route::post('donations/link', [DonationController::class, 'link'])->middleware('throttle:5,10,donation-link')->name('membership.donation.link');
});

// A member's gift link to the story they are reading (the link itself is the story's address with ?gift=).
Route::middleware(['web', 'reader.accounts'])->group(static function (): void {
    Route::post('gift-links/{article}', [GiftController::class, 'store'])->whereNumber('article')->middleware('throttle:20,1,gift')->name('membership.gift');
});

// The link in a group plan invitation (ro and en words; the token is the only secret, its hash is stored).
Route::middleware(['web', 'reader.accounts'])->group(static function (): void {
    foreach (['acces-grup', 'group-access'] as $word) {
        Route::get($word.'/{token}', [GroupJoinController::class, 'show'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:30,1,group')->name('membership.group.'.$word);
        Route::post($word.'/{token}', [GroupJoinController::class, 'store'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:10,1,group')->name('membership.group.join.'.$word);
    }
});
