<x-layouts.public :title="__('podcasts.public.title')" :description="__('podcasts.public.intro')" :canonical="url('podcast')" :json-ld="$jsonLd">
    <div class="nf-container nf-listing">
        <h1 class="nf-listing__title">{{ __('podcasts.public.title') }}</h1>
        <p class="nf-listing__intro">{{ __('podcasts.public.intro') }}</p>

        @forelse ($podcasts as $podcast)
            <article class="nf-show-row">
                @if ($podcast->coverUrl())
                    <img src="{{ $podcast->coverUrl() }}" alt="" width="112" height="112" class="nf-show-row__cover" loading="lazy">
                @endif
                <div>
                    <h2 class="nf-card__headline"><a href="{{ $podcast->url() }}">{{ $podcast->title }}</a></h2>
                    <p class="nf-card__standfirst">{{ \Illuminate\Support\Str::limit($podcast->description, 220) }}</p>
                    <p class="nf-card__meta">{{ $podcast->author }}</p>
                </div>
            </article>
        @empty
            <p>{{ __('podcasts.public.none') }}</p>
        @endforelse
    </div>
</x-layouts.public>
