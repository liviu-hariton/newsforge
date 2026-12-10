<?php

declare(strict_types=1);

use App\Modules\Audience\Http\Controllers\AccountController;
use App\Modules\Audience\Http\Controllers\AuthController;
use App\Modules\Audience\Http\Controllers\ListsController;
use App\Modules\Audience\Http\Controllers\SocialController;
use App\Modules\Audience\Http\Middleware\ReaderAccountsOn;
use App\Modules\Audience\Http\Middleware\SignedInReader;
use App\Modules\Audience\Support\EditionReaderPages as Words;
use App\Modules\Audience\Support\ReaderRoutes;
use Illuminate\Support\Facades\Route;

/*
| The reader's pages: "/cont/intrare" and "/account/sign-in" in the default
| edition, "/en/account/sign-in" in the others (both words answer). Every
| route is registered twice, bare and under its edition. None of them exists
| while the newsroom has reader accounts off (Settings → Readers).
*/
$route = ReaderRoutes::add(...);

Route::middleware(['web', ReaderAccountsOn::class])->group(static function () use ($route): void {
    $route('get', 'login', '', [AuthController::class, 'showLogin'], 'login');
    $route('post', 'login', '', [AuthController::class, 'login'], 'login.store');
    $route('post', 'link', '', [AuthController::class, 'sendLink'], 'link.send', middleware: ['throttle:10,1']);
    $route('get', 'link', '/{code}', [AuthController::class, 'link'], 'link', ['code' => '[A-Za-z0-9]{40}'], ['throttle:20,1']);
    $route('get', 'register', '', [AuthController::class, 'showRegister'], 'register');
    $route('post', 'register', '', [AuthController::class, 'register'], 'register.store', middleware: ['throttle:10,1']);
    $route('get', 'verify', '/{id}/{hash}', [AuthController::class, 'verify'], 'verify', ['id' => '[0-9]+', 'hash' => '[a-f0-9]{64}']);
    $route('get', 'forgot', '', [AuthController::class, 'showForgot'], 'forgot');
    $route('post', 'forgot', '', [AuthController::class, 'forgot'], 'forgot.store', middleware: ['throttle:10,1']);
    $route('get', 'reset', '/{token}', [AuthController::class, 'showReset'], 'reset', ['token' => '[A-Za-z0-9]{20,100}']);
    $route('post', 'reset', '', [AuthController::class, 'reset'], 'reset.store', middleware: ['throttle:10,1']);
    $route('post', 'logout', '', [AuthController::class, 'logout'], 'logout');
    $route('get', 'social', '/{provider}', [SocialController::class, 'redirect'], 'social', ['provider' => '[a-z]+'], ['throttle:20,1']);

    // The provider's callback: one address per language for every edition (the provider's app settings need a fixed one).
    foreach (Words::WORDS as $language => $words) {
        Route::get($words['account'].'/'.$words['social'].'/{provider}/callback', [SocialController::class, 'callback'])
            ->where('provider', '[a-z]+')->middleware('throttle:20,1')->name('readers.social.callback.'.$language);
    }

    Route::middleware(SignedInReader::class)->group(static function () use ($route): void {
        $route('get', null, '', [ListsController::class, 'saved'], 'account');
        $route('get', 'saved', '', [ListsController::class, 'saved'], 'saved');
        $route('post', 'saved', '', [ListsController::class, 'toggleSaved'], 'saved.toggle');
        $route('get', 'following', '', [ListsController::class, 'following'], 'following');
        $route('post', 'following', '', [ListsController::class, 'toggleFollow'], 'following.toggle');
        $route('get', 'history', '', [ListsController::class, 'history'], 'history');
        $route('delete', 'history', '', [ListsController::class, 'clearHistory'], 'history.clear');
        $route('post', 'verify', '', [AuthController::class, 'resendVerification'], 'verify.resend', middleware: ['throttle:6,1']);
        $route('get', 'preferences', '', [AccountController::class, 'preferences'], 'preferences');
        $route('put', 'preferences', '', [AccountController::class, 'savePreferences'], 'preferences.save');
        $route('put', 'preferences', '/profile', [AccountController::class, 'saveProfile'], 'profile.save');
        $route('put', 'preferences', '/email', [AccountController::class, 'changeEmail'], 'email.save', middleware: ['throttle:6,1']);
        $route('put', 'preferences', '/password', [AccountController::class, 'changePassword'], 'password.save', middleware: ['throttle:6,1']);
        $route('delete', 'social', '', [SocialController::class, 'disconnect'], 'social.disconnect');
        $route('get', 'data', '', [AccountController::class, 'data'], 'data');
        $route('get', 'data', '/export', [AccountController::class, 'export'], 'data.export', middleware: ['throttle:6,1']);
        $route('delete', 'data', '', [AccountController::class, 'destroy'], 'data.delete', middleware: ['throttle:6,1']);
    });
});
