<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Api\Http\Controllers\Admin\KeyController;
use App\Modules\Api\Http\Controllers\Admin\WebhookController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::ApiManage->value])->prefix('admin/api')->name('admin.api.')->group(static function (): void {
    Route::get('/', [KeyController::class, 'index'])->name('index');
    Route::get('keys/create', [KeyController::class, 'create'])->name('keys.create');
    Route::post('keys', [KeyController::class, 'store'])->name('keys.store');
    Route::delete('keys/{key}', [KeyController::class, 'destroy'])->whereNumber('key')->name('keys.destroy');

    Route::get('webhooks/create', [WebhookController::class, 'create'])->name('webhooks.create');
    Route::post('webhooks', [WebhookController::class, 'store'])->name('webhooks.store');
    Route::get('webhooks/{endpoint}', [WebhookController::class, 'show'])->whereNumber('endpoint')->name('webhooks.show');
    Route::put('webhooks/{endpoint}', [WebhookController::class, 'update'])->whereNumber('endpoint')->name('webhooks.update');
    Route::delete('webhooks/{endpoint}', [WebhookController::class, 'destroy'])->whereNumber('endpoint')->name('webhooks.destroy');
    Route::post('webhooks/{endpoint}/ping', [WebhookController::class, 'ping'])->whereNumber('endpoint')->name('webhooks.ping');
    Route::post('webhooks/{endpoint}/secret', [WebhookController::class, 'secret'])->whereNumber('endpoint')->name('webhooks.secret');
    Route::post('webhooks/{endpoint}/deliveries/{delivery}/retry', [WebhookController::class, 'retry'])->whereNumber(['endpoint', 'delivery'])->name('webhooks.retry');
});
