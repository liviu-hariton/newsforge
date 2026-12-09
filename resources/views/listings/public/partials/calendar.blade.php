{{-- The month (Monday first). Phones read it as a list of the days that have events. --}}
@php
    $prev = $month->subMonth()->format('Y-m');
    $next = $month->addMonth()->format('Y-m');
@endphp
<section class="nf-calendar" aria-labelledby="calendar-title">
    <header class="nf-calendar__head">
        <a class="nf-calendar__step" href="{{ $link(['month' => $prev]) }}" rel="nofollow" aria-label="{{ __('listings.public.previous_month') }}"><x-icon name="chevron-left" :size="20" /></a>
        <h2 class="nf-calendar__title" id="calendar-title">{{ $month->locale($locale)->translatedFormat('F Y') }}</h2>
        <a class="nf-calendar__step" href="{{ $link(['month' => $next]) }}" rel="nofollow" aria-label="{{ __('listings.public.next_month') }}"><x-icon name="chevron-right" :size="20" /></a>
    </header>
    <table class="nf-calendar__grid">
        <thead>
            <tr>@foreach (range(0, 6) as $d)<th scope="col"><abbr title="{{ $month->startOfWeek()->addDays($d)->locale($locale)->translatedFormat('l') }}">{{ $month->startOfWeek()->addDays($d)->locale($locale)->translatedFormat('D') }}</abbr></th>@endforeach</tr>
        </thead>
        <tbody>
            @foreach ($calendar as $week)
                <tr>
                    @foreach ($week as $cell)
                        <td @class(['nf-calendar__cell', 'nf-calendar__cell--out' => ! $cell['inMonth'], 'nf-calendar__cell--today' => $cell['date']->isToday(), 'nf-calendar__cell--busy' => $cell['events'] !== []])>
                            <span class="nf-calendar__num">{{ $cell['date']->format('j') }}</span>
                            @if ($cell['events'] !== [])
                                <span class="nf-calendar__day">{{ $cell['date']->locale($locale)->translatedFormat('l, j F') }}</span>
                                <ul>
                                    @foreach ($cell['events'] as $entry)
                                        <li><a href="{{ $listingPages->show($entry['listing']) }}">@unless ($entry['listing']->all_day)<span class="nf-calendar__time">{{ $entry['start']->timezone(config('app.timezone'))->format('H:i') }}</span> @endunless{{ $entry['listing']->title }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
