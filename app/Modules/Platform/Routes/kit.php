<?php

declare(strict_types=1);

use App\Modules\Platform\Http\Controllers\ComponentKitController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('admin/kit')->name('admin.kit')->group(static function (): void {
    Route::get('/', ComponentKitController::class);
    // The kit's delete buttons exercise the confirmation, then come back here.
    Route::delete('/', static fn () => to_route('admin.kit'))->name('.delete');
});
