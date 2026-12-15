<?php

declare(strict_types=1);

use App\Modules\Storylines\Http\Controllers\StorylinePageController;
use App\Modules\Storylines\Models\Storyline;
use Illuminate\Support\Facades\Route;

/* Storylines under /cronologie (Romanian) and /timeline (English); both are reserved paths. */
Route::middleware('web')->controller(StorylinePageController::class)->group(static function (): void {
    foreach (Storyline::WORDS as $locale => $word) {
        Route::get($word, 'index')->name('storylines.index.'.$locale);
        Route::get($word.'/{slug}', 'show')->where('slug', '[a-z0-9-]+')->name('storylines.show.'.$locale);
    }
});
