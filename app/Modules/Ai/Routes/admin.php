<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Ai\Http\Controllers\AiFeatureController;
use App\Modules\Ai\Http\Controllers\AiSettingsController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::AiManage->value])->prefix('admin/ai')->name('admin.ai.')->group(static function (): void {
    Route::get('/', [AiSettingsController::class, 'index'])->name('index');
    Route::put('/', [AiSettingsController::class, 'update'])->name('update');
    Route::get('features/{feature}', [AiFeatureController::class, 'edit'])->where('feature', '[a-z0-9_]+')->name('features.edit');
    Route::put('features/{feature}', [AiFeatureController::class, 'update'])->where('feature', '[a-z0-9_]+')->name('features.update');
    Route::post('features/{feature}/bench', [AiFeatureController::class, 'bench'])->where('feature', '[a-z0-9_]+')->middleware('throttle:20,1')->name('features.bench');
});
