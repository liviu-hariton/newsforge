<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Import\Http\Controllers\Admin\ImportController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::ImportRun->value])->prefix('admin/import')->name('admin.import.')->group(static function (): void {
    Route::get('/', [ImportController::class, 'index'])->name('index');
    Route::post('/', [ImportController::class, 'store'])->name('store');
    Route::get('{run}', [ImportController::class, 'show'])->whereNumber('run')->name('show');
    Route::post('{run}/cancel', [ImportController::class, 'cancel'])->whereNumber('run')->name('cancel');
});
