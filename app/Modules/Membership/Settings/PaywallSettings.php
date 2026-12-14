<?php

declare(strict_types=1);

namespace App\Modules\Membership\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The paywall rules (PLAN › Reader revenue): members-only stories always; a
 * meter and a registration wall when the newsroom wants them; sections that
 * stay free; reader groups with full access (a school, partners).
 */
final class PaywallSettings extends Settings
{
    /** Free stories a month before the membership ask; 0: no meter. */
    public int $meter_limit = 0;

    /** Stories a month before a free account is asked for; 0: no registration wall. */
    public int $registration_after = 0;

    /** Paragraphs shown before the paywall. */
    public int $teaser_blocks = 3;

    /** @var list<int> sections whose stories are never metered (premium stories stay members-only) */
    public array $free_category_ids = [];

    /** @var list<int> reader groups whose members read everything */
    public array $access_group_ids = [];

    /** Gift links each member may send a month; 0: no gift links. */
    public int $gift_links_per_month = 10;

    public static function group(): string
    {
        return 'paywall';
    }
}
