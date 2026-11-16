<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use App\Modules\Taxonomy\Http\Controllers\CategoryController;
use App\Modules\Taxonomy\Http\Controllers\TagController;
use App\Modules\Taxonomy\Http\Controllers\TopicController;
use Illuminate\Support\Facades\Route;

/*
| Admin → Categories, tags and topics (taxonomy.manage).
*/
Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::TaxonomyManage->value])
    ->prefix('admin/taxonomy')
    ->name('admin.taxonomy.')
    ->group(static function (): void {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('tags', TagController::class)->except('show');
        Route::resource('topics', TopicController::class)->except('show');
    });
