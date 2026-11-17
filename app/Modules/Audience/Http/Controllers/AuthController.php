<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\AccountRefused;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\SignIn\SocialSignIn;
use App\Modules\Audience\Support\AccountMailer;
use App\Modules\Audience\Support\ReaderLocale;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Signing up, in (password, e-mail link) and out, confirming the address and
 * choosing a new password, for readers. Never indexed.
 */
final readonly class AuthController
{
    private const int ATTEMPTS = 5;

    private const int ACCOUNT_ATTEMPTS = 20;

    public function __construct(private ReaderAccounts $accounts, private ReaderPages $pages, private ReaderLocale $locale) {}

    public function showLogin(Request $request, Drivers $drivers): Response|RedirectResponse
    {
        $locale = $this->locale->resolve($request);

        if ($this->accounts->current() instanceof ReaderView) {
            return redirect()->to($this->pages->url('account', $locale));
        }

        // "Save" or "Follow" sent the reader here: back to that page after signing in.
        $this->rememberNext($request);

        return $this->page('audience.auth.login', 'login_title', $locale, ['providers' => self::providers($drivers)]);
    }

    public function login(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['email' => ['required', 'email:rfc', 'max:190'], 'password' => ['required', 'string', 'max:200']], [], $this->attributes());
        $email = Str::lower(trim($request->string('email')->value()));
        $key = 'reader-login:'.$email.'|'.$request->ip();
        // Guessing one account from many addresses is slowed too.
        $account = 'reader-login:'.$email;

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            return back()->withErrors(['email' => __('audience.errors.throttled', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])])->onlyInput('email', 'form');
        }

        // Someone guessing this account from many places: the owner gets in with an e-mail link, which clears it.
        if (RateLimiter::tooManyAttempts($account, self::ACCOUNT_ATTEMPTS)) {
            return back()->withErrors(['email' => __('audience.errors.account_throttled')])->onlyInput('email', 'form');
        }

        try {
            $this->accounts->signIn($email, $request->string('password')->value(), $request->boolean('remember'));
        } catch (AccountRefused $refused) {
            RateLimiter::hit($key, 300);
            RateLimiter::hit($account, 900);

            return back()->withErrors(['email' => __('audience.errors.'.$refused->reason)])->onlyInput('email', 'form');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended($this->pages->url('account', $locale));
    }

    /** Sends a one-time sign-in link; the same answer whether or not the address has an account. */
    public function sendLink(Request $request, AccountMailer $mailer): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['email' => ['required', 'email:rfc', 'max:190']], [], $this->attributes());
        $email = Str::lower(trim($request->string('email')->value()));
        $this->rememberNext($request);

        // One link a minute per address, so nobody floods someone's inbox from here.
        if (RateLimiter::attempt('reader-link-sent:'.$email, 1, static fn (): bool => true, 60)) {
            $mailer->signInLink($email, $this->accounts->signInCode($email), $locale);
        }

        return back()->with('reader_status', __('audience.link_sent', ['email' => $email, 'minutes' => 20]));
    }

    public function link(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $code = $request->route('code');

        try {
            $reader = $this->accounts->signInWithCode(is_string($code) ? $code : '', $locale);
        } catch (AccountRefused $refused) {
            return redirect()->to($this->pages->url('login', $locale))->withErrors(['email' => __('audience.errors.'.$refused->reason)]);
        }

        $request->session()->regenerate();
        RateLimiter::clear('reader-login:'.$reader->email);

        return redirect()->intended($this->pages->url('account', $locale));
    }

    public function showRegister(Request $request, Drivers $drivers, Pages $content): Response|RedirectResponse
    {
        $locale = $this->locale->resolve($request);

        if ($this->accounts->current() instanceof ReaderView) {
            return redirect()->to($this->pages->url('account', $locale));
        }

        return $this->page('audience.auth.register', 'register_title', $locale, ['providers' => self::providers($drivers), 'trust' => $content->trustLinks($locale)]);
    }

    public function register(Request $request, AccountMailer $mailer): RedirectResponse
    {
        $locale = $this->locale->resolve($request);

        // A filled honeypot is a bot: it is shown the usual page, and no account is opened.
        if ($request->filled('website')) {
            return redirect()->to($this->pages->url('login', $locale));
        }

        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', 'max:200', Password::min(10)],
            'terms' => ['accepted'],
        ], [], $this->attributes());

        try {
            $reader = $this->accounts->register($request->string('name')->value(), $request->string('email')->value(), $request->string('password')->value(), $locale);
        } catch (AccountRefused) {
            return back()->withErrors(['email' => __('audience.errors.email_taken')])->onlyInput('name', 'email');
        }

        $request->session()->regenerate();
        $mailer->verification($reader);

        return redirect()->intended($this->pages->url('account', $locale))->with('reader_status', __('audience.registered', ['email' => $reader->email]));
    }

    public function verify(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        abort_unless($request->hasValidSignature() === true, 403);
        $id = $request->route('id');
        $hash = $request->route('hash');
        $ok = $this->accounts->verify(is_numeric($id) ? (int) $id : 0, is_string($hash) ? $hash : '');

        return redirect()->to($this->pages->url($this->accounts->current() instanceof ReaderView ? 'account' : 'login', $locale))
            ->with('reader_status', $ok ? __('audience.verified') : null)
            ->withErrors($ok ? [] : ['email' => __('audience.errors.link')]);
    }

    public function resendVerification(Request $request, AccountMailer $mailer): RedirectResponse
    {
        $this->locale->resolve($request);
        $reader = $this->accounts->current();

        if ($reader instanceof ReaderView && ! $reader->verified && RateLimiter::attempt('reader-verify:'.$reader->id, 1, static fn (): bool => true, 120)) {
            $mailer->verification($reader);
        }

        return back()->with('reader_status', __('audience.verification_sent'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $this->accounts->signOut();
        // A new session id; not a full invalidate, so staff signed in to the admin in the same browser stay signed in.
        $request->session()->forget('url.intended');
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return redirect()->to(url(rtrim($this->pages->url('login', $locale), '/')))->with('reader_status', __('audience.signed_out'));
    }

    public function showForgot(Request $request): Response
    {
        return $this->page('audience.auth.forgot', 'forgot_title', $this->locale->resolve($request));
    }

    public function forgot(Request $request, AccountMailer $mailer): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['email' => ['required', 'email:rfc', 'max:190']], [], $this->attributes());
        $email = Str::lower(trim($request->string('email')->value()));

        if (RateLimiter::attempt('reader-reset:'.$email, 1, static fn (): bool => true, 60)) {
            $token = $this->accounts->passwordResetToken($email);

            if ($token !== null) {
                $mailer->reset($email, $token, $locale);
            }
        }

        // The same answer whether or not an account has that e-mail.
        return back()->with('reader_status', __('audience.reset_sent', ['email' => $email]));
    }

    public function showReset(Request $request): Response
    {
        $locale = $this->locale->resolve($request);
        $token = $request->route('token');

        return $this->page('audience.auth.reset', 'reset_title', $locale, ['token' => is_string($token) ? $token : '', 'email' => $request->string('email')->limit(190, '')->value()]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate([
            'token' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', 'max:200', Password::min(10)],
        ], [], $this->attributes());

        if (! $this->accounts->resetPassword($request->string('email')->value(), $request->string('token')->value(), $request->string('password')->value())) {
            return back()->withErrors(['email' => __('audience.errors.reset')])->onlyInput('email');
        }

        // The owner proved the address: the lock others' guessing put on the account goes.
        RateLimiter::clear('reader-login:'.Str::lower(trim($request->string('email')->value())));

        return redirect()->to($this->pages->url('login', $locale))->with('reader_status', __('audience.reset_done'));
    }

    /**
     * The sign-in providers the newsroom switched on.
     *
     * @return list<DriverDefinition>
     */
    public static function providers(Drivers $drivers): array
    {
        return array_values(array_filter($drivers->enabled(DriverFamily::SignIn), static fn (DriverDefinition $d): bool => isset(SocialSignIn::PROVIDERS[$d->key])));
    }

    /** Where to come back to after signing in: this site's own paths only. */
    private function rememberNext(Request $request): void
    {
        $next = $request->string('next')->value();

        if (str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! str_contains($next, '\\') && preg_match('/[\s\x00-\x1F]/', $next) !== 1) {
            $request->session()->put('url.intended', url($next));
        }
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, string $title, string $locale, array $data = []): Response
    {
        return response()->view($view, ['locale' => $locale, 'pages' => $this->pages, 'title' => __('audience.'.$title), ...$data])->header('Cache-Control', 'no-store');
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return array_map(static fn (string $key): string => mb_strtolower((string) __('audience.fields.'.$key)), ['name' => 'name', 'email' => 'email', 'password' => 'password', 'token' => 'token', 'terms' => 'terms']);
    }
}
