<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Analytics\Http\Controllers\Admin\ReportController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::AnalyticsView->value])->get('admin/analytics', ReportController::class)->name('admin.analytics.index');
