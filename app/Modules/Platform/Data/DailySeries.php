<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

use Carbon\CarbonImmutable;

/**
 * Days on the newsroom's clock for dashboard figures: when today starts, and
 * a per-day count filled in for the days that had none.
 */
final class DailySeries
{
    public const int DAYS = 12;

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config()->string('app.timezone'))->startOfDay();
    }

    /** The first day of the series. */
    public static function since(int $days = self::DAYS): CarbonImmutable
    {
        return self::today()->subDays($days - 1);
    }

    /**
     * @param  iterable<object>  $rows  each with `day` (Y-m-d) and `total`
     * @return list<int> one count per day, oldest first, today last
     */
    public static function fill(iterable $rows, int $days = self::DAYS): array
    {
        $byDay = [];

        foreach ($rows as $row) {
            $day = $row->day ?? null;
            $total = $row->total ?? null;

            if (is_string($day) && is_numeric($total)) {
                $byDay[substr($day, 0, 10)] = (int) $total;
            }
        }

        $series = [];

        for ($day = self::since($days); $day->lte(self::today()); $day = $day->addDay()) {
            $series[] = $byDay[$day->toDateString()] ?? 0;
        }

        return $series;
    }

    /** The newsroom's time zone, the binding for `(column at time zone ?)::date` in per-day counts. */
    public static function timezone(): string
    {
        return config()->string('app.timezone');
    }
}
