<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Carbon\CarbonImmutable;

/** How often a plan renews: every `count` weeks, months or years (from SyncSHOP). */
enum PlanInterval: string
{
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    /** The moment one period after `$from` (month and year ends stay inside the month). */
    public function after(CarbonImmutable $from, int $count): CarbonImmutable
    {
        return match ($this) {
            self::Week => $from->addWeeks($count),
            self::Month => $from->addMonthsNoOverflow($count),
            self::Year => $from->addYearsNoOverflow($count),
        };
    }

    /** "lună", "2 luni": the period as a reader reads it after "pe" / "per". */
    public function every(int $count, ?string $locale = null): string
    {
        return trans_choice('membership.every.'.$this->value, $count, ['count' => $count], $locale);
    }

    public function label(): string
    {
        $label = __('membership.intervals.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
