<?php

declare(strict_types=1);

namespace App\Modules\Audience\Contracts;

use App\Modules\Audience\Data\AccountRefused;
use App\Modules\Audience\Data\ReaderView;

/**
 * Reader accounts (PLAN › Readers): signing up and in through the `reader`
 * guard, never the staff one, with a password, an e-mail link, or Google,
 * Facebook or X; confirmation and password resets; preferences; export and
 * erasure.
 */
interface ReaderAccounts
{
    /**
     * Whether readers can have accounts (Settings → Readers). Off: nobody signs
     * in or opens one, current() is always null, and features that need an
     * account step aside. Existing accounts are kept for when it is on again.
     */
    public function enabled(): bool;

    /** The reader signed in on this request, if any; never anyone while accounts are off. */
    public function current(): ?ReaderView;

    public function find(int $id): ?ReaderView;

    /**
     * Opens an account and signs it in.
     *
     * @throws AccountRefused email_taken
     */
    public function register(string $name, string $email, string $password, string $locale): ReaderView;

    /** @throws AccountRefused credentials, banned */
    public function signIn(string $email, string $password, bool $remember = false): ReaderView;

    public function signOut(): void;

    /** What the confirmation link carries: it changes when the e-mail does. */
    public function verificationHash(int $id): string;

    /** Confirms the e-mail behind a confirmation link; false when the link is not this account's. */
    public function verify(int $id, string $hash): bool;

    /** A reset token for the account with this e-mail; null when there is none (say nothing either way). */
    public function passwordResetToken(string $email): ?string;

    /** Sets a new password with a reset token, signing out other sessions; false when the token is not valid. */
    public function resetPassword(string $email, string $token, string $password): bool;

    /**
     * A one-time code for an e-mail link that lasts 20 minutes. It works for
     * any address, so the answer never tells whether an account exists.
     */
    public function signInCode(string $email): string;

    /**
     * Signs in with a code from an e-mail link, once; the link proves the
     * address. An address without an account gets one (name from the address).
     *
     * @throws AccountRefused link, banned
     */
    public function signInWithCode(string $code, string $locale): ReaderView;

    /**
     * Signs in with an outside account (Google, Facebook, X). An account the
     * reader connected signs in; a new address opens an account; an address
     * that already has an account is refused, so nobody takes over an account
     * by naming its e-mail elsewhere: its owner signs in and connects it.
     *
     * @throws AccountRefused email_taken, no_email, banned
     */
    public function signInWithIdentity(string $provider, string $providerId, ?string $email, string $name, string $locale): ReaderView;

    /** @throws AccountRefused identity_taken */
    public function connectIdentity(int $id, string $provider, string $providerId): void;

    /** @throws AccountRefused last_way (an account needs one way in) */
    public function disconnectIdentity(int $id, string $provider): void;

    /** @return list<string> the outside accounts connected */
    public function identities(int $id): array;

    public function updateProfile(int $id, string $name, string $locale): ReaderView;

    /** @param 'auto'|'light'|'dark' $theme */
    public function updatePreferences(int $id, string $theme, bool $largeText): ReaderView;

    /** Turns reading history on or off; off forgets what was kept. */
    public function setHistory(int $id, bool $enabled): void;

    /**
     * Changes the e-mail address; it must be confirmed again.
     *
     * @throws AccountRefused password, email_taken
     */
    public function changeEmail(int $id, ?string $password, string $email): ReaderView;

    /** @throws AccountRefused password */
    public function changePassword(int $id, ?string $current, string $new): void;

    /**
     * Everything the account holds (GDPR Art. 15, 20); other modules add theirs.
     *
     * @return array<string, mixed>
     */
    public function export(int $id): array;

    /**
     * Erases the account (GDPR Art. 17), confirmed with the password when it has one.
     *
     * @throws AccountRefused password
     */
    public function delete(int $id, ?string $password): void;
}
