@php
    $listing = $row['listing'];
    $photo = $listing->getFirstMedia(\App\Modules\Listings\Models\Listing::PHOTOS);
@endphp
<article @class(['nf-lcard', 'nf-lcard--classified', 'nf-lcard--featured' => $listing->isFeatured()])>
    <div class="nf-lcard__photo">
        @if ($photo && $photo->hasGeneratedConversion('thumb'))
            <img src="{{ $photo->getUrl('thumb') }}" alt="" width="240" height="240" loading="lazy" decoding="async">
        @else
            <x-icon name="photo" :size="24" />
        @endif
    </div>
    <div class="nf-lcard__body">
        <p class="nf-lcard__category">{{ implode(' · ', array_filter([$listing->category?->nameIn($locale), __('listings.offers.'.$listing->offer)])) }}</p>
        <h3 class="nf-lcard__title"><a href="{{ $listingPages->show($listing) }}">{{ $listing->title }}</a></h3>
        @if ($listing->offer === 'free')
            <p class="nf-lcard__price">{{ __('listings.public.free_item') }}</p>
        @elseif ($listing->price !== null)
            <p class="nf-lcard__price">{{ \App\Support\MoneyFormat::format($listing->money($listing->price), $locale) }}@if ($listing->negotiable) <span>{{ __('listings.public.negotiable') }}</span>@endif</p>
        @endif
        <p class="nf-lcard__meta">
            @if ($listing->isFeatured())<span class="nf-lcard__promoted">{{ __('listings.public.featured') }}</span>@endif
            <span>{{ $listing->locality }}</span>
            <span>{{ __('listings.sellers.'.$listing->seller) }}</span>
            <time datetime="{{ $listing->published_at?->toIso8601String() }}">{{ $listing->published_at?->locale($locale)->diffForHumans() }}</time>
        </p>
    </div>
</article>
