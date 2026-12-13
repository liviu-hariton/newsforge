<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Http\Controllers\DashboardController;
use App\Modules\Platform\Http\Controllers\EditionsController;
use App\Modules\Platform\Http\Controllers\IntegrationController;
use App\Modules\Platform\Http\Controllers\NewsroomController;
use App\Modules\Platform\Http\Controllers\NotificationController;
use App\Modules\Platform\Http\Controllers\RoleController;
use App\Modules\Platform\Http\Controllers\SchedulerController;
use App\Modules\Platform\Http\Controllers\SecurityController;
use App\Modules\Platform\Http\Controllers\SettingsController;
use App\Modules\Platform\Http\Controllers\StaffUserController;
use App\Modules\Platform\Http\Controllers\StorageController;
use App\Modules\Platform\Http\Controllers\TwoFactorMoveController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

/*
| The admin. Fortify's own routes (sign-in, password reset, two-factor setup
| under /admin/user/*) are registered by Fortify with the `admin` prefix.
*/
Route::middleware(['web', 'auth', RequireTwoFactor::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(static function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/security', SecurityController::class)->middleware('password.confirm')->name('security');
        Route::middleware('password.confirm')->prefix('security/two-factor/move')->name('security.two-factor.move.')->controller(TwoFactorMoveController::class)->group(static function (): void {
            Route::post('/', 'start')->name('start');
            Route::post('confirm', 'confirm')->middleware('throttle:6,1')->name('confirm');
            Route::delete('/', 'cancel')->name('cancel');
        });

        Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(static function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('latest', 'latest')->name('latest');
            Route::get('settings', 'settings')->name('settings');
            Route::put('settings', 'save')->name('save');
            Route::post('read', 'readAll')->name('read-all');
            Route::get('{notification}', 'open')->whereUuid('notification')->name('open');
        });

        Route::get('/settings', SettingsController::class)->name('settings');
        Route::prefix('settings')->name('settings.')->group(static function (): void {
            Route::middleware('can:'.Permission::UsersManage->value)->group(static function (): void {
                Route::resource('users', StaffUserController::class)->except('show');
                Route::post('users/{user}/two-factor-reset', [StaffUserController::class, 'resetTwoFactor'])->name('users.two-factor-reset');
            });

            Route::middleware('can:'.Permission::RolesManage->value)->group(static function (): void {
                Route::resource('roles', RoleController::class)->except('show');
            });

            Route::middleware('can:'.Permission::SettingsManage->value)->prefix('newsroom')->name('newsroom.')->controller(NewsroomController::class)
                ->group(static function (): void {
                    Route::get('/', 'edit')->name('edit');
                    Route::put('/', 'update')->name('update');
                });

            Route::middleware('can:'.Permission::SettingsManage->value)->prefix('languages')->name('languages.')->controller(EditionsController::class)
                ->group(static function (): void {
                    Route::get('/', 'edit')->name('edit');
                    Route::put('/', 'update')->name('update');
                });

            // The bucket's access keys are behind a fresh password check.
            Route::middleware(['can:'.Permission::SettingsManage->value, 'password.confirm'])->prefix('storage')->name('storage.')->controller(StorageController::class)
                ->group(static function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'update')->name('update');
                    Route::post('/test', 'test')->middleware('throttle:10,1')->name('test');
                    Route::post('/move', 'move')->name('move');
                });

            // Outside services; their credentials are behind a fresh password check.
            Route::middleware('can:'.Permission::SettingsManage->value)->prefix('integrations')->name('integrations.')->controller(IntegrationController::class)
                ->where(['family' => DriverFamily::pattern(), 'driver' => '[a-z0-9_\-]+'])
                ->group(static function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::middleware('password.confirm')->group(static function (): void {
                        Route::get('{family}/{driver}', 'edit')->name('edit');
                        Route::put('{family}/{driver}', 'update')->name('update');
                        Route::post('{family}/{driver}/test', 'test')->name('test');
                    });
                });

            Route::middleware('can:'.Permission::SchedulerManage->value)->prefix('scheduler')->name('scheduler.')->controller(SchedulerController::class)
                ->where(['name' => '[A-Za-z0-9:_.\-]+', 'key' => '[A-Za-z0-9:_.\-]+'])
                ->group(static function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::post('/pause', 'pause')->name('pause');
                    Route::get('/runs/{name}', 'runs')->name('runs');
                    Route::post('/runs/{name}', 'run')->name('run');
                    Route::get('/built-in/{key}', 'editBuiltIn')->name('built-in.edit');
                    Route::put('/built-in/{key}', 'updateBuiltIn')->name('built-in.update');
                    Route::delete('/built-in/{key}', 'resetBuiltIn')->name('built-in.reset');
                    // Tasks defined here run commands on the server: changing one asks for the password again.
                    Route::middleware('password.confirm')->group(static function (): void {
                        Route::get('/tasks/create', 'create')->name('create');
                        Route::post('/tasks', 'store')->name('store');
                        Route::get('/tasks/{task}/edit', 'edit')->name('edit');
                        Route::put('/tasks/{task}', 'update')->name('update');
                    });
                    Route::delete('/tasks/{task}', 'destroy')->name('destroy');
                });
        });
    });
