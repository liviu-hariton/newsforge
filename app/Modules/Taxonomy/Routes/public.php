<?php

declare(strict_types=1);

use App\Modules\Taxonomy\Http\Controllers\PublicPathController;
use Illuminate\Support\Facades\Route;

/*
| Registered after every module has booted, so specific routes win: this one
| takes whatever path is left and resolves it through the slug registry.
*/
Route::middleware('web')->group(static function (): void {
    Route::get('/', PublicPathController::class)->name('home');
    Route::get('{path}', PublicPathController::class)->where('path', '.+')->name('public.path');
});
