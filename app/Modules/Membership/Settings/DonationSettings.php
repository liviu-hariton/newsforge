<?php

declare(strict_types=1);

namespace App\Modules\Membership\Settings;

use Spatie\LaravelSettings\Settings;

/** Donations: on or off, the suggested amounts, monthly gifts, the supporters page. */
final class DonationSettings extends Settings
{
    public bool $enabled = false;

    /** Suggested amounts in the newsroom's currency, whole units: "25,50,100". */
    public string $amounts = '25,50,100';

    /** The smallest gift, whole units. */
    public int $minimum = 5;

    /** Monthly gifts (they need an account and a processor that keeps cards). */
    public bool $monthly = true;

    /** A public page naming the donors who agreed to it. */
    public bool $supporters_page = true;

    public static function group(): string
    {
        return 'donations';
    }

    /** @return list<int> */
    public function suggested(): array
    {
        return array_values(array_filter(array_map(intval(...), explode(',', $this->amounts)), static fn (int $amount): bool => $amount > 0));
    }
}
