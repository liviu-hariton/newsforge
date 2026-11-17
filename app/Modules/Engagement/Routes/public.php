<?php

declare(strict_types=1);

use App\Modules\Engagement\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(static function (): void {
    Route::post('polls/{poll}/vote', VoteController::class)->whereNumber('poll')->middleware('throttle:20,1')->name('polls.vote');
});
