<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Storylines\Http\Controllers\Admin\StorylineController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::StorylinesManage->value])->prefix('admin/storylines')->name('admin.storylines.')->controller(StorylineController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('{storyline}', 'edit')->whereNumber('storyline')->name('edit');
    Route::put('{storyline}', 'update')->whereNumber('storyline')->name('update');
    Route::delete('{storyline}', 'destroy')->whereNumber('storyline')->name('destroy');
    Route::post('{storyline}/stories', 'attach')->whereNumber('storyline')->name('attach');
    Route::delete('{storyline}/stories/{article}', 'detach')->whereNumber(['storyline', 'article'])->name('detach');
});
