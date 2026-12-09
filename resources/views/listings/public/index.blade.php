@php
    $tz = config('app.timezone');
    $link = static fn (array $params): string => $base.(($qs = http_build_query(array_filter([...$filters, ...$params], static fn ($v) => $v !== null && $v !== ''))) !== '' ? '?'.$qs : '');
    $when = $filters['when'] ?? null;
@endphp
<x-layouts.public :title="$title" :description="__('listings.public.intros.'.$type)" :canonical="$canonical" :robots="$robots" :alternates="$alternates" :json-ld="$jsonLd">
    <div class="nf-container nf-listing nf-listings">
        <header class="nf-listings__head">
            <div>
                <h1 class="nf-listing__title">{{ $title }}</h1>
                <p class="nf-listings__intro">{{ __('listings.public.intros.'.$type) }}</p>
            </div>
            @if ($submit)
                <a class="nf-button nf-button--primary" href="{{ $submit }}"><x-icon name="plus" :size="18" />{{ __('listings.public.submit.'.$type) }}</a>
            @endif
        </header>

        @if (session('listing_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('listing_status') }}</p>@endif

        <form class="nf-listings__filters" method="GET" action="{{ $base }}" role="search">
            @if ($type === 'event')
                <nav class="nf-listings__when" aria-label="{{ __('listings.public.when_label') }}">
                    @foreach (['' => 'upcoming', 'today' => 'today', 'weekend' => 'weekend', 'week' => 'week', 'month' => 'month'] as $value => $label)
                        <a href="{{ $link(['when' => $value ?: null, 'month' => null, 'page' => null]) }}" @if (($when ?? '') === $value && ! $month) aria-current="page" @endif>{{ __('listings.public.when.'.$label) }}</a>
                    @endforeach
                    <a href="{{ $link(['month' => ($month ?? now($tz))->format('Y-m'), 'when' => null, 'page' => null]) }}" @if ($month) aria-current="page" @endif><x-icon name="calendar-event" :size="16" />{{ __('listings.public.when.calendar') }}</a>
                </nav>
            @endif
            <div class="nf-listings__fields">
                <div class="nf-search__field">
                    <label for="l-q">{{ __('listings.public.search') }}</label>
                    <input id="l-q" type="search" name="q" value="{{ $search }}" maxlength="100" enterkeyhint="search">
                </div>
                @if ($categories->isNotEmpty())
                    <div class="nf-search__field">
                        <label for="l-category">{{ __('listings.fields.category_id') }}</label>
                        <select id="l-category" name="category">
                            <option value="">{{ __('listings.public.any_category') }}</option>
                            @foreach ($categories as $option)<option value="{{ $option->slug }}" @selected($category?->id === $option->id)>{{ $option->nameIn($locale) }}</option>@endforeach
                        </select>
                    </div>
                @endif
                @if ($type === 'classified')
                    <div class="nf-search__field">
                        <label for="l-offer">{{ __('listings.fields.offer') }}</label>
                        <select id="l-offer" name="offer">
                            <option value="">{{ __('listings.public.any_offer') }}</option>
                            @foreach (\App\Modules\Listings\Models\Listing::OFFERS as $offer)<option value="{{ $offer }}" @selected(($filters['offer'] ?? null) === $offer)>{{ __('listings.offers.'.$offer) }}</option>@endforeach
                        </select>
                    </div>
                @elseif ($type === 'job')
                    <div class="nf-search__field">
                        <label for="l-employment">{{ __('listings.fields.employment') }}</label>
                        <select id="l-employment" name="employment">
                            <option value="">{{ __('listings.public.any_employment') }}</option>
                            @foreach (\App\Modules\Listings\Models\Listing::EMPLOYMENT as $kind)<option value="{{ $kind }}" @selected(($filters['employment'] ?? null) === $kind)>{{ __('listings.employment.'.$kind) }}</option>@endforeach
                        </select>
                    </div>
                @endif
                @if ($when)<input type="hidden" name="when" value="{{ $when }}">@endif
                @if ($month)<input type="hidden" name="month" value="{{ $month->format('Y-m') }}">@endif
                <button type="submit" class="nf-button nf-button--outline">{{ __('listings.public.filter') }}</button>
            </div>
            @if (array_diff_key($filters, ['when' => 1, 'month' => 1]) !== [])
                <p class="nf-listings__clear"><a href="{{ $base.($month ? '?month='.$month->format('Y-m') : ($when ? '?when='.$when : '')) }}">{{ __('listings.public.clear') }}</a></p>
            @endif
        </form>

        @if ($month)
            @include('listings.public.partials.calendar')
        @elseif ($rows === [])
            <div class="nf-listings__empty">
                <p>{{ __($filters === [] ? 'listings.public.empty.'.$type : 'listings.public.empty_filtered') }}</p>
                @if ($submit && $filters === [])<p><a href="{{ $submit }}">{{ __('listings.public.submit.'.$type) }}</a></p>@endif
            </div>
        @else
            <div @class(['nf-listings__grid', 'nf-listings__grid--'.$type])>
                @foreach ($rows as $row)@include('listings.public.partials.card-'.$type)@endforeach
            </div>
        @endif

        @unless ($month)
            @include('public.partials.pager', ['query' => array_diff_key($filters, ['page' => 1])])
        @endunless
    </div>
</x-layouts.public>
