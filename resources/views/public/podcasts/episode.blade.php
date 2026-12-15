<x-layouts.public :title="$episode->title.' · '.$podcast->title" :description="\Illuminate\Support\Str::limit($episode->description, 160)" :canonical="$episode->url()" :image="$podcast->coverUrl()" :json-ld="$jsonLd">
    <x-slot:head><link rel="alternate" type="application/rss+xml" title="{{ $podcast->title }}" href="{{ $podcast->feedUrl() }}"></x-slot:head>
    <div class="nf-container nf-listing">
        <article class="nf-episode-page">
            <p class="nf-show__eyebrow"><a href="{{ $podcast->url() }}">{{ $podcast->title }}</a></p>
            <h1 class="nf-listing__title">{{ $episode->title }}</h1>
            @include('public.podcasts.episode-meta')

            <div class="nf-episode-page__player">
                @if ($podcast->coverUrl())<img src="{{ $podcast->coverUrl() }}" alt="" width="96" height="96" class="nf-episode-page__cover">@endif
                <audio class="nf-episode__player" controls preload="metadata" src="{{ $episode->audioUrl() }}" aria-label="{{ __('podcasts.episode.listen') }}: {{ $episode->title }}">
                    <a href="{{ $episode->audioUrl() }}">{{ __('podcasts.public.download') }}</a>
                </audio>
            </div>

            <div class="nf-episode-page__notes">
                @foreach ($episode->paragraphs() as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>

            <ul class="nf-episode-page__links">
                @if ($story)<li><a href="{{ $story->url }}">{{ __('podcasts.public.story') }}: {{ $story->headline }}</a></li>@endif
                <li><a href="{{ $episode->audioUrl() }}" download>{{ __('podcasts.public.download') }}</a></li>
                <li><a href="{{ $podcast->url() }}">{{ __('podcasts.public.all_episodes') }}</a></li>
            </ul>
        </article>
    </div>
</x-layouts.public>
