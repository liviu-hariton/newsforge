<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\AccountRefused;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\SignIn\SocialSignIn;
use App\Modules\Audience\Support\ReaderLocale;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Signing in (or connecting an account) with Google, Facebook or X. The
 * callback address is the same in every edition, as the provider's app
 * settings need one; the edition goes along in the session.
 */
final readonly class SocialController
{
    private const string SESSION = 'reader_social';

    public function __construct(private ReaderAccounts $accounts, private ReaderPages $pages, private ReaderLocale $locale, private Drivers $drivers) {}

    public function redirect(Request $request): SymfonyRedirect
    {
        $locale = $this->locale->resolve($request);
        $key = $this->provider($request);
        $request->session()->put(self::SESSION, ['locale' => $locale, 'connect' => $this->accounts->current() instanceof ReaderView]);

        return $this->driver($key)->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $key = $this->provider($request);
        $state = $request->session()->pull(self::SESSION);
        $state = is_array($state) ? $state : [];
        $locale = is_string($state['locale'] ?? null) ? $state['locale'] : app()->getLocale();
        app()->setLocale($locale);

        try {
            $user = $this->driver($key)->user();
        } catch (InvalidStateException) {
            return $this->failed($locale, 'link');
        } catch (Throwable $e) {
            report($e);

            return $this->failed($locale, 'provider');
        }

        $current = $this->accounts->current();
        $id = (string) $user->getId();

        try {
            if ($current instanceof ReaderView && ($state['connect'] ?? false) === true) {
                $this->accounts->connectIdentity($current->id, $key, $id);

                return redirect()->to($this->pages->url('preferences', $locale))->with('reader_status', __('audience.connected', ['provider' => self::name($key)]));
            }

            $this->accounts->signInWithIdentity($key, $id, $user->getEmail(), (string) ($user->getName() ?? $user->getNickname() ?? ''), $locale);
        } catch (AccountRefused $refused) {
            return $this->failed($locale, $refused->reason, $key);
        }

        $request->session()->regenerate();

        return redirect()->intended($this->pages->url('account', $locale));
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $reader = $this->accounts->current();
        abort_unless($reader instanceof ReaderView, 403);
        $key = $request->string('provider')->value();

        try {
            $this->accounts->disconnectIdentity($reader->id, $key);
        } catch (AccountRefused $refused) {
            return back()->withErrors(['provider' => __('audience.errors.'.$refused->reason)]);
        }

        return redirect()->to($this->pages->url('preferences', $locale))->with('reader_status', __('audience.disconnected', ['provider' => self::name($key)]));
    }

    public static function name(string $key): string
    {
        return SocialSignIn::PROVIDERS[$key] ?? $key;
    }

    private function failed(string $locale, string $reason, string $provider = ''): RedirectResponse
    {
        return redirect()->to($this->pages->url('login', $locale))->withErrors(['email' => __('audience.errors.social_'.$reason, ['provider' => self::name($provider)])]);
    }

    private function provider(Request $request): string
    {
        $key = $request->route('provider');
        abort_unless(is_string($key) && isset(SocialSignIn::PROVIDERS[$key]) && $this->drivers->isEnabled(DriverFamily::SignIn, $key), 404);

        return $key;
    }

    private function driver(string $key): Provider
    {
        return $this->drivers->make(DriverFamily::SignIn, $key, SocialSignIn::class)->provider($key, url('account/connect/'.$key.'/callback'));
    }
}
