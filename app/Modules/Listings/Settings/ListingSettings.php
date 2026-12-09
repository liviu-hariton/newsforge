<?php

declare(strict_types=1);

namespace App\Modules\Listings\Settings;

use Brick\Money\Money;
use Spatie\LaravelSettings\Settings;

/**
 * Listings → Settings: which types the site shows, which readers may send,
 * what publishing and featuring cost (minor units, the newsroom's currency),
 * how long a classified or a job stays up. Events end on their own.
 */
final class ListingSettings extends Settings
{
    /** @var list<string> the types the site shows */
    public array $types = ['event', 'classified', 'job'];

    /** @var list<string> the types readers may send */
    public array $reader_types = ['event', 'classified', 'job'];

    /** @var array<string, int> type => fee for publishing, minor units; 0 = free */
    public array $fees = ['event' => 0, 'classified' => 0, 'job' => 0];

    /** @var array<string, int> type => fee for a featured placement, minor units; 0 = not offered */
    public array $featured_fees = ['event' => 0, 'classified' => 0, 'job' => 0];

    public int $featured_days = 7;

    /** @var array<string, int> type => days a listing stays up (classifieds and jobs) */
    public array $durations = ['classified' => 30, 'job' => 30];

    public int $max_photos = 6;

    /** Days before expiry the author is told they can renew. */
    public int $remind_days = 3;

    public static function group(): string
    {
        return 'listings';
    }

    public function shows(string $type): bool
    {
        return in_array($type, $this->types, true);
    }

    public function readersMay(string $type): bool
    {
        return $this->shows($type) && in_array($type, $this->reader_types, true);
    }

    public function fee(string $type): Money
    {
        return Money::ofMinor($this->fees[$type] ?? 0, config()->string('newsforge.currency'));
    }

    public function featuredFee(string $type): Money
    {
        return Money::ofMinor($this->featured_fees[$type] ?? 0, config()->string('newsforge.currency'));
    }

    public function duration(string $type): int
    {
        return max(1, $this->durations[$type] ?? 30);
    }
}
