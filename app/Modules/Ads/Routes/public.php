<?php

declare(strict_types=1);

use App\Modules\Ads\Http\Controllers\ClickController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->get('ads/click/{campaign}', ClickController::class)->whereNumber('campaign')->middleware('throttle:60,1')->name('ads.click');
