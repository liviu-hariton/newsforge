<x-layouts.public :title="$podcast->title" :description="\Illuminate\Support\Str::limit($podcast->description, 160)" :canonical="$page === 1 ? $podcast->url() : $podcast->url().'?page='.$page" :image="$podcast->coverUrl()" :json-ld="$jsonLd">
    <x-slot:head><link rel="alternate" type="application/rss+xml" title="{{ $podcast->title }}" href="{{ $podcast->feedUrl() }}"></x-slot:head>
    <div class="nf-container nf-listing">
        <header @class(['nf-show', 'nf-show--cover' => $podcast->coverUrl()])>
            @if ($podcast->coverUrl())
                <img src="{{ $podcast->coverUrl() }}" alt="" width="200" height="200" class="nf-show__cover">
            @endif
            <div>
                <p class="nf-show__eyebrow"><a href="{{ route('podcasts.index') }}">{{ __('podcasts.public.title') }}</a></p>
                <h1 class="nf-listing__title">{{ $podcast->title }}</h1>
                <p class="nf-show__author">{{ $podcast->author }}</p>
                @foreach ($podcast->paragraphs() as $paragraph)
                    <p class="nf-show__description">{{ $paragraph }}</p>
                @endforeach
                <div class="nf-show__follow">
                    <p class="nf-show__follow-title"><x-icon name="rss" :size="16" /> {{ __('podcasts.public.follow') }}</p>
                    <p class="nf-show__feed"><a href="{{ $podcast->feedUrl() }}" type="application/rss+xml">{{ $podcast->feedUrl() }}</a></p>
                    <p class="nf-card__meta">{{ __('podcasts.public.follow_help') }}</p>
                </div>
            </div>
        </header>

        <h2 class="nf-section-heading">{{ __('podcasts.public.episodes') }}</h2>
        @foreach ($episodes as $episode)
            <article class="nf-card nf-episode">
                <div class="nf-card__body">
                    @include('public.podcasts.episode-meta')
                    <h3 class="nf-card__headline"><a href="{{ $episode->url() }}">{{ $episode->title }}</a></h3>
                    @if ($episode->paragraphs())<p class="nf-card__standfirst">{{ \Illuminate\Support\Str::limit($episode->paragraphs()[0], 240) }}</p>@endif
                </div>
                <audio class="nf-episode__player" controls preload="none" src="{{ $episode->audioUrl() }}" aria-label="{{ __('podcasts.episode.listen') }}: {{ $episode->title }}">
                    <a href="{{ $episode->audioUrl() }}">{{ __('podcasts.public.download') }}</a>
                </audio>
            </article>
        @endforeach

        @include('public.partials.pager', ['page' => $page, 'pages' => $pages, 'base' => $podcast->url()])
    </div>
</x-layouts.public>
