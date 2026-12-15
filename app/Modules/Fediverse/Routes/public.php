<?php

declare(strict_types=1);

use App\Modules\Fediverse\Http\Controllers\ActorController;
use App\Modules\Fediverse\Http\Controllers\InboxController;
use App\Modules\Fediverse\Http\Controllers\WebFingerController;
use Illuminate\Support\Facades\Route;

/*
| The fediverse (ActivityPub): read and posted to by other servers. Outside the web group: no session, no cookies,
| no CSRF token; every post is checked by its HTTP signature. All of it answers 404 while the switch is off.
*/
Route::middleware('throttle:240,1')->group(static function (): void {
    Route::get('.well-known/webfinger', WebFingerController::class)->name('fediverse.webfinger');
    Route::get('activitypub/actors/{username}', [ActorController::class, 'show'])->where('username', '[a-z0-9_]+')->name('fediverse.actor');
    Route::get('activitypub/actors/{username}/outbox', [ActorController::class, 'outbox'])->where('username', '[a-z0-9_]+')->name('fediverse.outbox');
    Route::get('activitypub/actors/{username}/followers', [ActorController::class, 'followers'])->where('username', '[a-z0-9_]+')->name('fediverse.followers');
    Route::get('activitypub/notes/{article}', [ActorController::class, 'note'])->whereNumber('article')->name('fediverse.note');
    Route::post('activitypub/actors/{username}/inbox', [InboxController::class, 'personal'])->where('username', '[a-z0-9_]+')->name('fediverse.inbox');
    Route::post('activitypub/inbox', [InboxController::class, 'shared'])->name('fediverse.shared-inbox');
});
