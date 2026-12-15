<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Podcasts\Http\Controllers\Admin\EpisodeController;
use App\Modules\Podcasts\Http\Controllers\Admin\PodcastController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::PodcastsManage->value])->prefix('admin/podcasts')->name('admin.podcasts.')->group(static function (): void {
    Route::get('/', [PodcastController::class, 'index'])->name('index');
    Route::post('/', [PodcastController::class, 'store'])->name('store');
    Route::get('{podcast}', [PodcastController::class, 'edit'])->whereNumber('podcast')->name('edit');
    Route::put('{podcast}', [PodcastController::class, 'update'])->whereNumber('podcast')->name('update');
    Route::delete('{podcast}', [PodcastController::class, 'destroy'])->whereNumber('podcast')->name('destroy');

    Route::post('{podcast}/episodes', [EpisodeController::class, 'store'])->whereNumber('podcast')->name('episodes.store');
    Route::get('{podcast}/episodes/{episode}', [EpisodeController::class, 'edit'])->whereNumber(['podcast', 'episode'])->name('episodes.edit');
    Route::get('{podcast}/episodes/{episode}/audio', [EpisodeController::class, 'audio'])->whereNumber(['podcast', 'episode'])->name('episodes.audio');
    Route::put('{podcast}/episodes/{episode}', [EpisodeController::class, 'update'])->whereNumber(['podcast', 'episode'])->name('episodes.update');
    Route::delete('{podcast}/episodes/{episode}', [EpisodeController::class, 'destroy'])->whereNumber(['podcast', 'episode'])->name('episodes.destroy');
});
