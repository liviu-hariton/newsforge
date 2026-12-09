@php
    $listing = $row['listing'];
    $logo = $listing->getFirstMedia(\App\Modules\Listings\Models\Listing::PHOTOS);
    $words = collect(preg_split('/\s+/u', (string) $listing->employer))->filter();
    $initials = ($words->filter(fn (string $w): bool => mb_strtoupper(mb_substr($w, 0, 1)) === mb_substr($w, 0, 1) && preg_match('/^\p{L}/u', $w) === 1)->whenEmpty(fn () => $words))->take(2)->map(fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $closes = $listing->deadline && $listing->expires_at ? $listing->deadline->endOfDay()->min($listing->expires_at) : ($listing->deadline ?? $listing->expires_at);
@endphp
<article @class(['nf-lcard', 'nf-lcard--job', 'nf-lcard--featured' => $listing->isFeatured()])>
    <div class="nf-lcard__employer">
        @if ($logo && $logo->hasGeneratedConversion('thumb'))
            <img class="nf-lcard__logo" src="{{ $logo->getUrl('thumb') }}" alt="" width="40" height="40" loading="lazy" decoding="async">
        @else
            <span class="nf-lcard__logo" aria-hidden="true">{{ $initials }}</span>
        @endif
        <span>{{ $listing->employer }}</span>
    </div>
    <h3 class="nf-lcard__title"><a href="{{ $listingPages->show($listing) }}">{{ $listing->title }}</a></h3>
    <ul class="nf-lcard__tags">
        <li>{{ $listing->online ? __('listings.public.remote') : $listing->locality }}</li>
        <li>{{ __('listings.employment.'.$listing->employment) }}</li>
        @if ($listing->price !== null)<li>@include('listings.public.partials.salary')</li>@endif
        @if ($listing->category)<li>{{ $listing->category->nameIn($locale) }}</li>@endif
    </ul>
    <p class="nf-lcard__meta">
        @if ($listing->isFeatured())<span class="nf-lcard__promoted">{{ __('listings.public.featured') }}</span>@endif
        @if ($closes)<span>{{ __('listings.public.apply_until', ['date' => $closes->timezone(config('app.timezone'))->locale($locale)->translatedFormat('j M')]) }}</span>@endif
    </p>
</article>
