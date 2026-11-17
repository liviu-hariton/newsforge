<?php

declare(strict_types=1);

use App\Modules\Live\Http\Controllers\UpdatesController;
use Illuminate\Support\Facades\Route;

// Polled by open live pages; answers are the same for every reader with access, so they cache briefly.
Route::middleware(['web', 'throttle:120,1'])->get('feed/live/{story}', UpdatesController::class)->whereNumber('story')->name('live.updates');
