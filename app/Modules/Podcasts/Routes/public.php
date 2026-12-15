<?php

declare(strict_types=1);

use App\Modules\Podcasts\Http\Controllers\PodcastPageController;
use Illuminate\Support\Facades\Route;

/*
| Podcasts under /podcast ("podcast" is a reserved path). The feed and the
| audio are outside the web group: no session or cookie for podcast apps.
*/
Route::middleware('web')->controller(PodcastPageController::class)->group(static function (): void {
    Route::get('podcast', 'index')->name('podcasts.index');
    Route::get('podcast/{slug}', 'show')->where('slug', '[a-z0-9-]+')->name('podcasts.show');
    Route::get('podcast/{slug}/{key}', 'episode')->where(['slug' => '[a-z0-9-]+', 'key' => '[0-9]+(-[a-z0-9-]*)?'])->name('podcasts.episode');
});

Route::controller(PodcastPageController::class)->middleware('throttle:240,1')->group(static function (): void {
    Route::get('podcast/{slug}/feed.xml', 'feed')->where('slug', '[a-z0-9-]+')->name('podcasts.feed');
    Route::get('podcast/{slug}/audio/{id}.{ext}', 'audio')->where(['slug' => '[a-z0-9-]+', 'id' => '[0-9]+', 'ext' => 'mp3|m4a|aac'])->name('podcasts.audio');
});
