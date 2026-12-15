<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Social\Http\Controllers\Admin\SocialPostController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SocialPost->value])->prefix('admin/social')->name('admin.social.')->group(static function (): void {
    Route::post('stories/{article}', [SocialPostController::class, 'store'])->whereNumber('article')->middleware('throttle:30,1')->name('post');
});
