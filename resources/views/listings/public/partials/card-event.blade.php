@php
    $listing = $row['listing'];
    $place = implode(' · ', array_filter([$listing->online ? __('listings.public.online') : ($listing->venue ?? $listing->locality)]));
@endphp
<article @class(['nf-lcard', 'nf-lcard--event', 'nf-lcard--featured' => $listing->isFeatured()])>
    @include('listings.public.partials.datebox', ['start' => $row['start'], 'decorative' => true])
    <div class="nf-lcard__body">
        @if ($listing->isFeatured())<span class="nf-lcard__promoted">{{ __('listings.public.featured') }}</span>@endif
        <h3 class="nf-lcard__title"><a href="{{ $listingPages->show($listing) }}">{{ $listing->title }}</a></h3>
        <p class="nf-lcard__meta">
            @php($day = $row['start']->timezone(config('app.timezone')))
            <time datetime="{{ $row['start']->toIso8601String() }}"><span class="visually-hidden">{{ $day->locale($locale)->translatedFormat('l, j F') }}, </span>@if ($day->isToday()){{ __('listings.public.today') }}, @elseif ($day->isTomorrow()){{ __('listings.public.tomorrow') }}, @endif@include('listings.public.partials.when', ['start' => $row['start'], 'end' => $row['end']])</time>
            @if ($place !== '')<span>{{ $place }}</span>@endif
            @if ($listing->price === 0)<span>{{ __('listings.public.free_entry') }}</span>@elseif ($listing->price !== null)<span>{{ \App\Support\MoneyFormat::format($listing->money($listing->price), $locale) }}</span>@endif
        </p>
        @if ($listing->category)<p class="nf-lcard__category">{{ $listing->category->nameIn($locale) }}@if ($listing->recurrence) · {{ __('listings.public.repeats.'.$listing->recurrence) }}@endif</p>@endif
    </div>
</article>
