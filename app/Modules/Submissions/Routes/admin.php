<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Submissions\Http\Controllers\Admin\SubmissionInboxController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::SubmissionsManage->value])->prefix('admin/submissions')->name('admin.submissions.')->controller(SubmissionInboxController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::put('settings', 'settings')->name('settings');
    Route::get('{submission}', 'show')->whereNumber('submission')->name('show');
    Route::get('{submission}/files/{file}', 'file')->whereNumber(['submission', 'file'])->name('file');
    Route::post('{submission}/files/{file}/library', 'library')->whereNumber(['submission', 'file'])->name('library');
    Route::put('{submission}', 'decide')->whereNumber('submission')->name('decide');
    Route::delete('{submission}', 'destroy')->whereNumber('submission')->name('destroy');
});
