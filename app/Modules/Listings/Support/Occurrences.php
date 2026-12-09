<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use Carbon\CarbonImmutable;

/**
 * When an event happens: once, or every week or month on the same weekday or
 * date until a last day. A monthly event on the 31st skips shorter months.
 */
final class Occurrences
{
    /** A recurrence never runs further than this, whatever the last day says. */
    private const int MAX = 400;

    /**
     * Its dates from $from (inclusive, by end time) to $to (exclusive, by start time).
     *
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable|null}>
     */
    public static function between(Listing $event, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($event->starts_at === null) {
            return [];
        }

        $length = $event->ends_at === null ? 0 : max(0, $event->ends_at->getTimestamp() - $event->starts_at->getTimestamp());
        $last = self::lastDay($event);
        $found = [];

        foreach (self::starts($event) as $start) {
            if ($start->greaterThanOrEqualTo($to) || ($last instanceof CarbonImmutable && $start->greaterThan($last))) {
                break;
            }

            $end = $event->ends_at === null ? null : $start->addSeconds($length);

            if (($end ?? $start->endOfDay())->greaterThanOrEqualTo($from)) {
                $found[] = ['start' => $start, 'end' => $end];
            }
        }

        return $found;
    }

    /** @return array{start: CarbonImmutable, end: CarbonImmutable|null}|null the next (or current) date */
    public static function next(Listing $event, ?CarbonImmutable $now = null): ?array
    {
        $now ??= CarbonImmutable::now();

        return self::between($event, $now, $now->addYears(3))[0] ?? null;
    }

    /** When the event is over: the end of its last date. */
    public static function over(Listing $event): ?CarbonImmutable
    {
        if ($event->starts_at === null) {
            return null;
        }

        if ($event->recurrence === null || $event->recurrence_until === null) {
            return $event->ends_at ?? $event->starts_at->endOfDay();
        }

        $dates = self::between($event, $event->starts_at, $event->recurrence_until->addDay()->startOfDay());
        $final = $dates === [] ? ['start' => $event->starts_at, 'end' => $event->ends_at] : array_last($dates);

        return $final['end'] ?? $final['start']->endOfDay();
    }

    /** @return iterable<CarbonImmutable> */
    private static function starts(Listing $event): iterable
    {
        // On the newsroom's clock, so a weekly 19:00 stays at 19:00 across a change to summer time.
        $first = $event->starts_at?->setTimezone(config()->string('app.timezone'));

        if ($first === null) {
            return;
        }

        if ($event->recurrence === null) {
            yield $first;

            return;
        }

        for ($i = 0; $i < self::MAX; $i++) {
            if ($event->recurrence === 'weekly') {
                yield $first->addWeeks($i);
            } else {
                $date = $first->addMonthsNoOverflow($i);

                if ($date->day === $first->day) {
                    yield $date;
                }
            }
        }
    }

    private static function lastDay(Listing $event): ?CarbonImmutable
    {
        return $event->recurrence === null ? null : ($event->recurrence_until?->endOfDay() ?? $event->starts_at?->addYear());
    }
}
