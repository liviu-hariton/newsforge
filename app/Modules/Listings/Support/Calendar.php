<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Models\Listing;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/** Events by day for a month, and one event as an iCalendar file. */
final class Calendar
{
    /**
     * The weeks of a month, Monday first, each day with the events on it.
     *
     * @param  Collection<int, Listing>  $events
     * @return list<list<array{date: CarbonImmutable, inMonth: bool, events: list<array{listing: Listing, start: CarbonImmutable, end: CarbonImmutable|null}>}>>
     */
    public static function month(Collection $events, CarbonImmutable $month): array
    {
        $first = $month->startOfMonth();
        $gridStart = $first->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $first->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $byDay = [];

        foreach ($events as $event) {
            foreach (Occurrences::between($event, $gridStart, $gridEnd) as $date) {
                $byDay[$date['start']->setTimezone($month->getTimezone())->toDateString()][] = ['listing' => $event, ...$date];
            }
        }

        $weeks = [];

        for ($day = $gridStart; $day->lessThanOrEqualTo($gridEnd); $day = $day->addDay()) {
            $list = $byDay[$day->toDateString()] ?? [];
            usort($list, static fn (array $a, array $b): int => $a['start']->getTimestamp() <=> $b['start']->getTimestamp());
            $weeks[intdiv((int) $gridStart->diffInDays($day), 7)][] = ['date' => $day, 'inMonth' => $day->month === $first->month, 'events' => $list];
        }

        return array_values($weeks);
    }

    /** RFC 5545: one VEVENT, its repetition as an RRULE, lines folded at 75 octets. */
    public static function ics(Listing $event, string $url, string $host, string $locale): string
    {
        $start = $event->starts_at ?? CarbonImmutable::now();
        $utc = static fn (CarbonImmutable $time): string => $time->utc()->format('Ymd\THis\Z');
        $tz = config()->string('app.timezone');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Newsforge//Listings//'.strtoupper($locale),
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:listing-'.$event->id.'@'.$host,
            'DTSTAMP:'.$utc($event->updated_at),
        ];

        if ($event->all_day) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$start->setTimezone($tz)->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.($event->ends_at ?? $start)->setTimezone($tz)->addDay()->format('Ymd');
        } else {
            $lines[] = 'DTSTART:'.$utc($start);
            $lines[] = 'DTEND:'.$utc($event->ends_at ?? $start->addHours(2));
        }

        if ($event->recurrence !== null) {
            $lines[] = 'RRULE:FREQ='.($event->recurrence === 'weekly' ? 'WEEKLY' : 'MONTHLY').($event->recurrence_until !== null ? ';UNTIL='.$utc($event->recurrence_until->setTimezone($tz)->endOfDay()) : '');
        }

        $place = implode(', ', array_filter([$event->venue, $event->street, $event->locality]));
        $lines[] = 'SUMMARY:'.self::escape($event->title);
        $lines[] = 'DESCRIPTION:'.self::escape(mb_strimwidth($event->body, 0, 1500, '…')."\n\n".$url);
        $lines[] = 'URL:'.$url;

        if ($event->online && $event->online_url !== null) {
            $lines[] = 'LOCATION:'.self::escape($event->online_url);
        } elseif ($place !== '') {
            $lines[] = 'LOCATION:'.self::escape($place);
        }

        if ($event->latitude !== null && $event->longitude !== null) {
            $lines[] = 'GEO:'.$event->latitude.';'.$event->longitude;
        }

        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\\,', '\\n', '\\n', '\\n'], $text);
    }

    /** Lines longer than 75 octets continue on the next line after a space, never inside a character. */
    private static function fold(string $line): string
    {
        $out = '';
        $width = 0;

        foreach (mb_str_split($line) as $char) {
            $bytes = strlen($char);

            if ($width + $bytes > 75) {
                $out .= "\r\n ";
                $width = 1;
            }

            $out .= $char;
            $width += $bytes;
        }

        return $out;
    }
}
