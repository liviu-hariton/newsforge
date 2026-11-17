<?php

declare(strict_types=1);

use App\Modules\Membership\Http\Controllers\AccountController;
use App\Modules\Membership\Http\Controllers\DonateController;
use App\Modules\Membership\Http\Controllers\JoinController;
use App\Modules\Membership\Support\MembershipPages;
use Illuminate\Support\Facades\Route;

$editions = implode('|', array_filter(config()->array('newsforge.editions.locales'), is_string(...))) ?: 'none';

Route::middleware('web')->group(static function () use ($editions): void {
    foreach (MembershipPages::WORDS as $language => $words) {
        foreach (['' => '', '{edition}/' => '.edition'] as $prefix => $suffix) {
            $where = $prefix === '' ? [] : ['edition' => $editions];
            Route::get($prefix.$words['plans'], [JoinController::class, 'plans'])->where($where)->name('membership.plans.'.$language.$suffix);
            Route::post($prefix.$words['plans'], [JoinController::class, 'join'])->where($where)->middleware('throttle:10,1')->name('membership.join.'.$language.$suffix);
            Route::get($prefix.$words['thanks'], [JoinController::class, 'thanks'])->where($where)->name('membership.thanks.'.$language.$suffix);
            Route::get($prefix.$words['account'], [AccountController::class, 'show'])->where($where)->name('membership.account.'.$language.$suffix);
            Route::post($prefix.$words['account'].'/cancel', [AccountController::class, 'cancel'])->where($where)->name('membership.cancel.'.$language.$suffix);
            Route::post($prefix.$words['account'].'/resume', [AccountController::class, 'resume'])->where($where)->name('membership.resume.'.$language.$suffix);
            Route::post($prefix.$words['account'].'/pay', [AccountController::class, 'pay'])->where($where)->middleware('throttle:10,1')->name('membership.pay.'.$language.$suffix);
            Route::post($prefix.$words['account'].'/card', [AccountController::class, 'forgetCard'])->where($where)->name('membership.card.'.$language.$suffix);
            Route::get($prefix.$words['donate'], [DonateController::class, 'show'])->where($where)->name('membership.donate.'.$language.$suffix);
            Route::post($prefix.$words['donate'], [DonateController::class, 'give'])->where($where)->middleware('throttle:10,1')->name('membership.give.'.$language.$suffix);
            Route::get($prefix.$words['donated'], [DonateController::class, 'thanks'])->where($where)->name('membership.donated.'.$language.$suffix);
            Route::get($prefix.$words['supporters'], [DonateController::class, 'supporters'])->where($where)->name('membership.supporters.'.$language.$suffix);
            Route::post($prefix.$words['account'].'/donation/{donation}/cancel', [DonateController::class, 'cancel'])->where([...$where, 'donation' => '[0-9]+'])->name('membership.donation.cancel.'.$language.$suffix);
            Route::get($prefix.$words['account'].'/invoice/{invoice}', [AccountController::class, 'invoice'])->where([...$where, 'invoice' => '[0-9]+'])->middleware('throttle:30,1')->name('membership.invoice.'.$language.$suffix);
        }
    }
});
