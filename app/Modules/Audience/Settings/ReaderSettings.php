<?php

declare(strict_types=1);

namespace App\Modules\Audience\Settings;

use Spatie\LaravelSettings\Settings;

/** Whether readers can have accounts on the site at all (Settings → Readers). */
final class ReaderSettings extends Settings
{
    /**
     * Off: nobody signs in or opens an account, and everything that needs one
     * (comments, votes, saving and following, memberships, readers' listings,
     * the registration wall) steps aside. Existing accounts are kept.
     */
    public bool $accounts = true;

    public static function group(): string
    {
        return 'readers';
    }
}
