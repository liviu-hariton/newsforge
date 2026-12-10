<?php

declare(strict_types=1);

namespace App\Modules\Audience\Accounts;

use App\Modules\Audience\Actions\EraseReader;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\AccountRefused;
use App\Modules\Audience\Data\ReaderRegistered;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Models\ReaderIdentity;
use App\Modules\Audience\Settings\ReaderSettings;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use LogicException;

/** Adapted from SyncSHOP's shopper accounts (read-only reference), for readers. */
final readonly class SessionReaderAccounts implements ReaderAccounts
{
    public const string GUARD = 'reader';

    /** Minutes a sign-in link works. */
    public const int CODE_MINUTES = 20;

    /** The session remembers which password it was opened with: a reset or change elsewhere ends it. */
    private const string FINGERPRINT = 'reader_password_fingerprint';

    public function __construct(private ReaderSettings $settings) {}

    public function enabled(): bool
    {
        return $this->settings->accounts;
    }

    public function current(): ?ReaderView
    {
        if (! $this->settings->accounts) {
            return null;
        }

        $reader = $this->guard()->user();

        if (! $reader instanceof Reader) {
            return null;
        }

        $session = session()->get(self::FINGERPRINT);

        // A session (or remember-me cookie) from before a password change or reset, or a closed account: signed out.
        if ($reader->banned_at !== null || ($session !== null && (! is_string($session) || ! hash_equals($session, $this->fingerprint($reader))))) {
            $this->signOut();

            return null;
        }

        if ($session === null) {
            session()->put(self::FINGERPRINT, $this->fingerprint($reader));
        }

        return $reader->toView();
    }

    public function find(int $id): ?ReaderView
    {
        return Reader::query()->find($id)?->toView();
    }

    public function register(string $name, string $email, string $password, string $locale): ReaderView
    {
        $email = $this->normal($email);

        if (Reader::query()->where('email', $email)->exists()) {
            throw new AccountRefused('email_taken');
        }

        $reader = Reader::query()->create(['email' => $email, 'password' => $password, 'name' => trim($name), 'locale' => $locale, 'last_login_at' => now()]);
        event(new ReaderRegistered($reader->id));
        $this->login($reader);

        return $reader->toView();
    }

    public function signIn(string $email, string $password, bool $remember = false): ReaderView
    {
        $reader = Reader::query()->where('email', $this->normal($email))->first();

        // The same answer (and about the same time) whether the e-mail or the password is wrong.
        if (! $reader instanceof Reader || $reader->password === null || ! Hash::check($password, $reader->password)) {
            if (! $reader instanceof Reader || $reader->password === null) {
                Hash::make($password);
            }

            throw new AccountRefused('credentials');
        }

        if ($reader->banned_at !== null) {
            throw new AccountRefused('banned');
        }

        $this->login($reader, $remember);

        return $reader->toView();
    }

    public function signOut(): void
    {
        $this->guard()->logout();
        session()->forget(self::FINGERPRINT);
    }

    public function verificationHash(int $id): string
    {
        $email = Reader::query()->whereKey($id)->value('email');

        return hash_hmac('sha256', 'verify|'.$id.'|'.(is_string($email) ? $email : ''), config()->string('app.key'));
    }

    public function verify(int $id, string $hash): bool
    {
        $reader = Reader::query()->find($id);

        if (! $reader instanceof Reader || ! hash_equals($this->verificationHash($id), $hash)) {
            return false;
        }

        if ($reader->email_verified_at === null) {
            $reader->update(['email_verified_at' => now()]);
        }

        return true;
    }

    public function passwordResetToken(string $email): ?string
    {
        $reader = Reader::query()->where('email', $this->normal($email))->first();

        return $reader instanceof Reader && $reader->banned_at === null ? $this->broker()->createToken($reader) : null;
    }

    public function resetPassword(string $email, string $token, string $password): bool
    {
        $reader = Reader::query()->where('email', $this->normal($email))->first();

        if (! $reader instanceof Reader || ! $this->broker()->tokenExists($reader, $token)) {
            return false;
        }

        // Whoever could read the reset e-mail owns the address: it counts as confirmed.
        $reader->password = $password;
        $reader->email_verified_at ??= now()->toImmutable();
        $reader->setRememberToken(Str::random(60));
        $reader->save();
        $this->broker()->deleteToken($reader);

        return true;
    }

    public function signInCode(string $email): string
    {
        $code = Str::random(40);
        // The cache knows the code only by its hash; the address is never in the link.
        Cache::put($this->codeKey($code), $this->normal($email), now()->addMinutes(self::CODE_MINUTES));

        return $code;
    }

    public function signInWithCode(string $code, string $locale): ReaderView
    {
        $email = Cache::pull($this->codeKey($code));

        if (! is_string($email) || $email === '') {
            throw new AccountRefused('link');
        }

        $reader = Reader::query()->where('email', $email)->first();

        if (! $reader instanceof Reader) {
            $reader = Reader::query()->create(['email' => $email, 'name' => Str::limit(Str::before($email, '@'), 120, ''), 'locale' => $locale, 'email_verified_at' => now()]);
            event(new ReaderRegistered($reader->id));
        }

        if ($reader->banned_at !== null) {
            throw new AccountRefused('banned');
        }

        $reader->email_verified_at ??= now()->toImmutable();
        $this->login($reader);

        return $reader->toView();
    }

    public function signInWithIdentity(string $provider, string $providerId, ?string $email, string $name, string $locale): ReaderView
    {
        $identity = ReaderIdentity::query()->where('provider', $provider)->where('provider_id', $providerId)->first();
        $reader = $identity instanceof ReaderIdentity ? Reader::query()->find($identity->reader_id) : null;

        if (! $reader instanceof Reader) {
            $email = $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $this->normal($email) : null;

            if ($email === null) {
                throw new AccountRefused('no_email');
            }

            if (Reader::query()->where('email', $email)->exists()) {
                throw new AccountRefused('email_taken');
            }

            $reader = DB::transaction(static function () use ($email, $name, $locale, $provider, $providerId): Reader {
                // The provider vouches for the address it gives.
                $reader = Reader::query()->create(['email' => $email, 'name' => trim($name) !== '' ? Str::limit(trim($name), 120, '') : Str::before($email, '@'), 'locale' => $locale, 'email_verified_at' => now()]);
                ReaderIdentity::query()->create(['reader_id' => $reader->id, 'provider' => $provider, 'provider_id' => $providerId]);

                return $reader;
            });
            event(new ReaderRegistered($reader->id));
        }

        if ($reader->banned_at !== null) {
            throw new AccountRefused('banned');
        }

        $this->login($reader);

        return $reader->toView();
    }

    public function connectIdentity(int $id, string $provider, string $providerId): void
    {
        $owner = ReaderIdentity::query()->where('provider', $provider)->where('provider_id', $providerId)->value('reader_id');

        if ($owner !== null && $owner !== $id) {
            throw new AccountRefused('identity_taken');
        }

        ReaderIdentity::query()->updateOrCreate(['reader_id' => $id, 'provider' => $provider], ['provider_id' => $providerId]);
    }

    public function disconnectIdentity(int $id, string $provider): void
    {
        $reader = Reader::query()->findOrFail($id);

        // Without a password the e-mail link still works, so an account with a confirmed address is never locked out.
        if ($reader->password === null && $reader->email_verified_at === null && $reader->identities()->count() <= 1) {
            throw new AccountRefused('last_way');
        }

        $reader->identities()->where('provider', $provider)->delete();
    }

    public function identities(int $id): array
    {
        return array_values(array_filter(ReaderIdentity::query()->where('reader_id', $id)->orderBy('provider')->pluck('provider')->all(), is_string(...)));
    }

    public function updateProfile(int $id, string $name, string $locale): ReaderView
    {
        $reader = Reader::query()->findOrFail($id);
        $reader->update(['name' => trim($name), 'locale' => $locale]);

        return $reader->toView();
    }

    public function updatePreferences(int $id, string $theme, bool $largeText): ReaderView
    {
        $reader = Reader::query()->findOrFail($id);
        $prefs = is_array($reader->preferences) ? $reader->preferences : [];
        $reader->update(['preferences' => [...$prefs, 'theme' => $theme, 'large_text' => $largeText]]);

        return $reader->toView();
    }

    public function setHistory(int $id, bool $enabled): void
    {
        Reader::query()->whereKey($id)->update(['history_enabled' => $enabled]);

        if (! $enabled) {
            DB::table('reading_history')->where('reader_id', $id)->delete();
        }
    }

    public function changeEmail(int $id, ?string $password, string $email): ReaderView
    {
        $reader = Reader::query()->findOrFail($id);
        $email = $this->normal($email);

        if ($reader->password !== null && ($password === null || ! Hash::check($password, $reader->password))) {
            throw new AccountRefused('password');
        }

        if ($email === $reader->email) {
            return $reader->toView();
        }

        if (Reader::query()->where('email', $email)->exists()) {
            throw new AccountRefused('email_taken');
        }

        $reader->update(['email' => $email, 'email_verified_at' => null]);

        return $reader->toView();
    }

    public function changePassword(int $id, ?string $current, string $new): void
    {
        $reader = Reader::query()->findOrFail($id);

        if ($reader->password !== null && ($current === null || ! Hash::check($current, $reader->password))) {
            throw new AccountRefused('password');
        }

        $reader->password = $new;
        $reader->setRememberToken(Str::random(60));
        $reader->save();

        // This session goes on with the new password; every other one ends.
        session()->put(self::FINGERPRINT, $this->fingerprint($reader));
    }

    public function export(int $id): array
    {
        $reader = Reader::query()->findOrFail($id);

        return [
            'name' => $reader->name,
            'email' => $reader->email,
            'email_confirmed' => $reader->email_verified_at?->toIso8601String(),
            'language' => $reader->locale,
            'preferences' => $reader->preferences ?? [],
            'reading_history_enabled' => $reader->history_enabled,
            'connected_accounts' => $this->identities($id),
            'created_at' => $reader->created_at->toIso8601String(),
            'last_sign_in' => $reader->last_login_at?->toIso8601String(),
        ];
    }

    public function delete(int $id, ?string $password): void
    {
        $reader = Reader::query()->findOrFail($id);

        if ($reader->password !== null && ($password === null || ! Hash::check($password, $reader->password))) {
            throw new AccountRefused('password');
        }

        resolve(EraseReader::class)->handle($reader);
    }

    private function login(Reader $reader, bool $remember = false): void
    {
        $this->guard()->login($reader, $remember);
        session()->put(self::FINGERPRINT, $this->fingerprint($reader));
        $reader->last_login_at = now()->toImmutable();
        $reader->save();
    }

    private function fingerprint(Reader $reader): string
    {
        return hash_hmac('sha256', 'reader|'.$reader->id.'|'.($reader->password ?? ''), config()->string('app.key'));
    }

    private function normal(string $email): string
    {
        return Str::lower(trim($email));
    }

    private function codeKey(string $code): string
    {
        return 'reader-link:'.hash('sha256', $code);
    }

    private function guard(): StatefulGuard
    {
        $guard = Auth::guard(self::GUARD);

        return $guard instanceof StatefulGuard ? $guard : throw new LogicException('The reader guard must be a session guard.');
    }

    private function broker(): PasswordBroker
    {
        $broker = Password::broker('readers');

        return $broker instanceof PasswordBroker ? $broker : throw new LogicException('The readers password broker is missing.');
    }
}
