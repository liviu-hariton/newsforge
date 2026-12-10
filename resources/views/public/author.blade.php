<x-layouts.public :title="__('content.public.stories_by', ['name' => $author->name])" :description="$author->getTranslation('bio', $locale, false) ?: null" :canonical="$page === 1 ? $canonical : $canonical.'?page='.$page" :json-ld="$jsonLd ?? []">
    <div class="nf-container nf-listing">
        <header @class(['nf-author', 'nf-author--photo' => $photo])>
            @if ($photo)<x-media.picture :media="$photo" ratio="square" sizes="120px" class="nf-author__photo" alt="" />@endif
            <div>
                <div class="nf-front__title">
                    <h1 class="nf-listing__title">{{ $author->name }}</h1>
                    <x-follow-button type="author" :id="$author->id" :name="$author->name" />
                </div>
                @if ($author->getTranslation('job_title', $locale, false))<p class="nf-author__role">{{ $author->getTranslation('job_title', $locale, false) }}</p>@endif
                @if ($author->getTranslation('bio', $locale, false))<p class="nf-author__bio">{{ $author->getTranslation('bio', $locale, false) }}</p>@endif
                @if ($author->getTranslation('expertise', $locale, false))<p class="nf-author__meta"><strong>{{ __('content.public.expertise') }}:</strong> {{ $author->getTranslation('expertise', $locale, false) }}</p>@endif
                @if ($author->email || $author->profiles)
                    <ul class="nf-author__links">
                        @if ($author->email)<li><a href="mailto:{{ $author->email }}">{{ $author->email }}</a></li>@endif
                        @foreach ($author->profiles ?? [] as $profile)<li><a href="{{ $profile }}" rel="me noopener">{{ parse_url($profile, PHP_URL_HOST) }}</a></li>@endforeach
                    </ul>
                @endif
            </div>
        </header>

        <h2 class="nf-section-heading">{{ __('content.public.stories_by', ['name' => $author->name]) }}</h2>
        @forelse ($stories as $story)
            <x-public.story-card :story="$story" variant="text" :heading-level="3" />
        @empty
            <p>{{ __('content.public.no_stories') }}</p>
        @endforelse

        @include('public.partials.pager', ['page' => $page, 'pages' => $pages, 'base' => $canonical])
    </div>
</x-layouts.public>
