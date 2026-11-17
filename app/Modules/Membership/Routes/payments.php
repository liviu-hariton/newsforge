<?php

declare(strict_types=1);

use App\Modules\Membership\Http\Controllers\PaymentController;
use App\Modules\Membership\Http\Controllers\PromptController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(static function (): void {
    Route::get('payments/return/{reference}', [PaymentController::class, 'returned'])->whereUuid('reference')->middleware('throttle:30,1')->name('payments.return');
    Route::get('payments/demo/{reference}', [PaymentController::class, 'demo'])->whereUuid('reference')->middleware('signed')->name('payments.demo');
    Route::get('p/{prompt}', [PromptController::class, 'click'])->whereNumber('prompt')->middleware('throttle:60,1')->name('prompts.click');
    Route::post('payments/demo/{reference}', [PaymentController::class, 'decide'])->whereUuid('reference')->middleware('signed')->name('payments.demo.decide');
});

// Banks post the reader back to a fixed address, from their own site: no session or CSRF token to expect.
Route::match(['get', 'post'], 'payments/back/{driver}', [PaymentController::class, 'back'])->where('driver', '[a-z0-9_-]+')->middleware('throttle:30,1')->name('payments.back');
