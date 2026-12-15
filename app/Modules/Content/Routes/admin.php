<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Content\Http\Controllers\ArticleController;
use App\Modules\Content\Http\Controllers\ArticleSuggestionController;
use App\Modules\Content\Http\Controllers\AuthorController;
use App\Modules\Content\Http\Controllers\EditingAidController;
use App\Modules\Content\Http\Controllers\LegalArchiveController;
use App\Modules\Content\Http\Controllers\PageController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

/*
| Admin → Stories (content.create; the controller checks editing, publishing
| and corrections per article), Authors (authors.manage), Pages (pages.manage).
*/
Route::middleware(['web', 'auth', RequireTwoFactor::class])
    ->prefix('admin/content')
    ->name('admin.content.')
    ->group(static function (): void {
        Route::middleware('can:'.Permission::ContentCreate->value)->group(static function (): void {
            Route::resource('articles', ArticleController::class)->except('show');
            Route::post('articles/{article}/unpublish', [ArticleController::class, 'unpublish'])->name('articles.unpublish');
            Route::post('articles/{article}/updates', [ArticleController::class, 'correct'])->name('articles.correct');
            Route::post('articles/{article}/revisions/{revision}/restore', [ArticleController::class, 'restore'])->name('articles.restore');
            Route::get('articles/{article}/revisions/{revision}', [ArticleController::class, 'diff'])->name('articles.diff');
            Route::post('articles/{article}/translations', [ArticleController::class, 'translate'])->name('articles.translate');
            Route::post('articles/{article}/suggest', ArticleSuggestionController::class)->middleware('throttle:30,1')->name('articles.suggest');
            Route::post('articles/{article}/aids/{aid}', EditingAidController::class)->where('aid', 'headlines|key_points|tags|copy_edit')->middleware('throttle:30,1')->name('articles.aids');
        });

        Route::middleware('can:'.Permission::LegalManage->value)->group(static function (): void {
            Route::get('legal', [LegalArchiveController::class, 'index'])->name('legal.index');
            Route::get('legal/{takedown}', [LegalArchiveController::class, 'show'])->whereNumber('takedown')->name('legal.show');
            Route::post('legal/{takedown}/lift', [LegalArchiveController::class, 'lift'])->whereNumber('takedown')->name('legal.lift');
            Route::post('articles/{article}/takedown', [LegalArchiveController::class, 'store'])->name('articles.takedown');
        });

        Route::middleware('can:'.Permission::AuthorsManage->value)->group(static function (): void {
            Route::resource('authors', AuthorController::class)->except('show');
        });

        Route::middleware('can:'.Permission::PagesManage->value)->group(static function (): void {
            Route::resource('pages', PageController::class)->except('show');
        });
    });
