<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Modules\Contacts\Http\Controllers\ContactController;
use App\Modules\Contacts\Http\Controllers\StoryContactsController;
use App\Modules\Platform\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', RequireTwoFactor::class, 'can:'.Permission::ContactsView->value])->prefix('admin')->name('admin.')->group(static function (): void {
    Route::resource('contacts', ContactController::class)->names('contacts');
    Route::post('contacts/{contact}/reveal', [ContactController::class, 'reveal'])->middleware('throttle:30,1')->name('contacts.reveal');
    Route::get('contacts/{contact}/export', [ContactController::class, 'export'])->name('contacts.export');

    Route::post('stories/{story}/contacts', [StoryContactsController::class, 'link'])->whereNumber('story')->name('contacts.link');
    Route::delete('stories/{story}/contacts/{contact}', [StoryContactsController::class, 'unlink'])->whereNumber('story')->name('contacts.unlink');
});
