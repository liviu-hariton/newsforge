<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Engagement\Http\Controllers\Admin\PollController;
use App\Modules\Engagement\Http\Controllers\Admin\QuestionInboxController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::PollsManage->value])->prefix('admin/polls')->name('admin.polls.')->controller(PollController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('choices', 'choices')->name('choices');
    Route::get('create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('{poll}/edit', 'edit')->whereNumber('poll')->name('edit');
    Route::put('{poll}', 'update')->whereNumber('poll')->name('update');
    Route::post('{poll}/close', 'close')->whereNumber('poll')->name('close');
});

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::QuestionsManage->value])->prefix('admin/questions')->name('admin.questions.')->controller(QuestionInboxController::class)->group(static function (): void {
    Route::get('/', 'index')->name('index');
    Route::put('settings', 'settings')->name('settings');
    Route::post('{question}/plan', 'plan')->whereNumber('question')->name('plan');
    Route::post('{question}/answer', 'answer')->whereNumber('question')->name('answer');
    Route::post('{question}/status', 'status')->whereNumber('question')->name('status');
    Route::delete('{question}', 'destroy')->whereNumber('question')->name('destroy');
});
