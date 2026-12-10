<?php

declare(strict_types=1);

namespace App\Modules\Audience\Actions;

use App\Modules\Audience\Settings\ReaderSettings;

/**
 * Turns reader accounts on or off (Settings → Readers). Nothing is deleted:
 * accounts, saved stories and follows wait for accounts to be on again.
 */
final readonly class SetReaderAccounts
{
    public function __construct(private ReaderSettings $settings) {}

    public function handle(bool $on): void
    {
        $this->settings->accounts = $on;
        $this->settings->save();
    }
}
