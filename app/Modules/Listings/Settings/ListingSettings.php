<?php

declare(strict_types=1);

namespace App\Modules\Listings\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Listings → Settings: which types the site shows, who may post each of
 * them, how the newsroom's own listings run and when authors are reminded.
 * What posting costs is in the plans (Listings → Plans). Events end on
 * their own.
 */
final class ListingSettings extends Settings
{
    public const string NOBODY = 'nobody';

    public const string ACCOUNTS = 'accounts';

    public const string EVERYONE = 'everyone';

    public const array POSTING = [self::NOBODY, self::ACCOUNTS, self::EVERYONE];

    /** @var list<string> the types the site shows */
    public array $types = ['event', 'classified', 'job'];

    /** @var array<string, string> type => who may post it besides the newsroom: nobody, accounts, everyone */
    public array $posting = ['event' => self::ACCOUNTS, 'classified' => self::ACCOUNTS, 'job' => self::ACCOUNTS];

    /** @var array<string, int> type => days one of the newsroom's own listings stays up (classifieds and jobs) */
    public array $durations = ['classified' => 30, 'job' => 30];

    /** Photos on one of the newsroom's own classifieds. */
    public int $max_photos = 6;

    /** Days before expiry the author is told they can renew. */
    public int $remind_days = 3;

    /** An account's listings skip the moderator after this many approved ones; 0 = never. */
    public int $trusted_after = 0;

    public static function group(): string
    {
        return 'listings';
    }

    public function shows(string $type): bool
    {
        return in_array($type, $this->types, true);
    }

    /** Who may post a type now; nobody while its section is off. */
    public function posting(string $type): string
    {
        return $this->shows($type) ? ($this->posting[$type] ?? self::NOBODY) : self::NOBODY;
    }

    /** Whether readers with an account may post it. */
    public function readersMay(string $type): bool
    {
        return $this->posting($type) !== self::NOBODY;
    }

    /** Whether people without an account may post it too. */
    public function guestsMay(string $type): bool
    {
        return $this->posting($type) === self::EVERYONE;
    }

    public function duration(string $type): int
    {
        return max(1, $this->durations[$type] ?? 30);
    }

    /** Photos on a listing no plan says otherwise about. */
    public function photos(string $type): int
    {
        return $type === 'classified' ? max(1, $this->max_photos) : 1;
    }
}
