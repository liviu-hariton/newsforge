<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Staff sign-in for the admin (routes under /admin, views in
 * resources/views/platform/auth). Two-factor authentication is required by
 * App\Modules\Platform\Http\Middleware\RequireTwoFactor.
 */
final class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(static fn (): Factory|View => view('platform.auth.login'));
        Fortify::requestPasswordResetLinkView(static fn (): Factory|View => view('platform.auth.forgot-password'));
        Fortify::resetPasswordView(static fn (Request $request): Factory|View => view('platform.auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(static fn (): Factory|View => view('platform.auth.two-factor-challenge'));
        Fortify::confirmPasswordView(static fn (): Factory|View => view('platform.auth.confirm-password'));

        Password::defaults(static fn (): Password => Password::min(12)->max(255));

        // Signing in with a password (and, when set up, the two-factor code) is a
        // fresh password check, so screens behind `password.confirm` do not ask
        // again straight after login. A sign-in from the remember-me cookie is
        // not: Laravel fires the same event for it, and the cookie alone proves
        // nothing about who holds it.
        Event::listen(Login::class, static function (Login $event): void {
            if ($event->guard !== config('fortify.guard') || Auth::guard($event->guard)->viaRemember() || ! request()->hasSession()) {
                return;
            }

            request()->session()->passwordConfirmed();
        });

        // Counted per account and IP address: Fortify's key is the account the typed
        // e-mail resolves to, so no spelling of it opens a fresh set of attempts.
        RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(5)->by(resolve(LoginRateLimiter::class)->throttleKeyFor($request)));

        RateLimiter::for('two-factor', static fn (Request $request): Limit => Limit::perMinute(5)->by($request->session()->get('login.id')));
    }
}
