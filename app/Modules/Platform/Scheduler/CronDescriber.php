<?php

declare(strict_types=1);

namespace App\Modules\Platform\Scheduler;

use Carbon\CarbonImmutable;
use Cron\CronExpression;

/**
 * A five-field cron expression as a short sentence in the admin's language,
 * shown next to the expression (after Harmoniq). The expression stays the
 * source of truth: a combination this does not recognise falls back to its
 * raw minute and hour fields.
 */
final class CronDescriber
{
    public static function describe(string $expression): string
    {
        if (! CronExpression::isValidExpression($expression)) {
            return self::t('invalid');
        }

        [$minute, $hour, $day, $month, $weekday] = array_slice(array_pad(preg_split('/\s+/', trim($expression)) ?: [], 5, '*'), 0, 5);

        $sentence = self::time($minute, $hour, daily: $day === '*' && $weekday === '*' && $month === '*');

        if ($day !== '*') {
            $step = self::stepOf($day);
            $sentence .= ', '.($step !== null
                ? self::choice('every_x_days', $step)
                : self::t('on_day_of_month', ['days' => self::list($day, static fn (int $value): string => (string) $value)]));
        }

        if ($weekday !== '*') {
            $weekdays = self::list($weekday, self::weekdayName(...));
            $sentence .= $day !== '*'
                ? ' '.self::t('or_weekday', ['weekdays' => $weekdays])
                : ', '.self::t('on_weekday', ['weekdays' => $weekdays]);
        }

        if ($month !== '*') {
            $step = self::stepOf($month);
            $sentence .= ', '.($step !== null
                ? self::choice('every_x_months', $step)
                : self::t('in_month', ['months' => self::list($month, self::monthName(...))]));
        }

        return $sentence;
    }

    /** A cron weekday's name (0 and 7 are Sunday) in the admin's language. */
    public static function weekdayName(int $weekday): string
    {
        $date = new CarbonImmutable('2024-01-07')->addDays($weekday % 7)->locale(app()->getLocale());

        return $date instanceof CarbonImmutable ? $date->translatedFormat('l') : (string) $weekday;
    }

    public static function monthName(int $month): string
    {
        $date = new CarbonImmutable(sprintf('2024-%02d-01', max(1, min(12, $month))))->locale(app()->getLocale());

        return $date instanceof CarbonImmutable ? $date->translatedFormat('F') : (string) $month;
    }

    private static function time(string $minute, string $hour, bool $daily): string
    {
        $minuteStep = self::stepOf($minute);
        $hourStep = self::stepOf($hour);

        if ($minute === '*' && $hour === '*') {
            return self::t('every_minute');
        }

        if ($minuteStep !== null && $hour === '*') {
            return self::choice('every_x_minutes', $minuteStep);
        }

        if ($minuteStep === null && $hour === '*') {
            return self::t('at_minute_every_hour', ['minutes' => self::list($minute, static fn (int $value): string => sprintf(':%02d', $value))]);
        }

        if ($hourStep !== null && $minuteStep === null) {
            $at = $minute === '*' ? 0 : (is_numeric($minute) ? (int) $minute : null);

            if ($at !== null) {
                return $at === 0
                    ? self::choice('every_x_hours', $hourStep)
                    : self::choice('every_x_hours_at_minute', $hourStep, ['minute' => sprintf(':%02d', $at)]);
            }
        }

        if ($minuteStep === null && $hourStep === null && ! str_contains($minute.$hour, '-')) {
            $times = [];

            foreach (self::values($hour === '*' ? implode(',', range(0, 23)) : $hour) as $h) {
                foreach (self::values($minute === '*' ? '0' : $minute) as $m) {
                    $times[] = sprintf('%02d:%02d', $h, $m);
                }
            }

            sort($times);

            if (count($times) <= 6) {
                return self::t($daily ? 'daily_at' : 'at_time', ['times' => self::join($times)]);
            }
        }

        return self::t('raw', ['minute' => $minute, 'hour' => $hour]);
    }

    /**
     * @param  callable(int): string  $label
     */
    private static function list(string $field, callable $label): string
    {
        $pieces = [];

        foreach (explode(',', $field) as $token) {
            if (preg_match('/^(\d+)-(\d+)$/', $token, $matches) === 1) {
                $pieces[] = self::t('through', ['from' => $label((int) $matches[1]), 'to' => $label((int) $matches[2])]);
            } elseif (is_numeric($token)) {
                $pieces[] = $label((int) $token);
            } else {
                $pieces[] = $token;
            }
        }

        return self::join($pieces);
    }

    /**
     * @return list<int>
     */
    private static function values(string $field): array
    {
        return array_values(array_unique(array_map(intval(...), array_filter(explode(',', $field), is_numeric(...)))));
    }

    private static function stepOf(string $field): ?int
    {
        return preg_match('/^\*\/(\d+)$/', $field, $matches) === 1 ? (int) $matches[1] : null;
    }

    /**
     * @param  list<string>  $items
     */
    private static function join(array $items): string
    {
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }

        $last = array_pop($items);

        return self::t('and', ['items' => implode(', ', $items), 'last' => $last]);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function t(string $key, array $replace = []): string
    {
        $text = __('platform.scheduler.human.'.$key, $replace);

        return is_string($text) ? $text : $key;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice('platform.scheduler.human.'.$key, $count, ['count' => $count, ...$replace]);
    }
}
