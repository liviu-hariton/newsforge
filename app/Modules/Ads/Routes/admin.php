<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Ads\Http\Controllers\Admin\CampaignController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::AdsManage->value])->prefix('admin/ads')->name('admin.ads.')->controller(CampaignController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('{campaign}/edit', 'edit')->whereNumber('campaign')->name('edit');
    Route::put('{campaign}', 'update')->whereNumber('campaign')->name('update');
});
