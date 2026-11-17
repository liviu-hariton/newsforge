{{-- A front (home, category, tag or topic page): its sections, then the paginated list. --}}
<x-layouts.public :title="$title" :description="$description" :canonical="$canonical" :alternates="$alternates" :json-ld="$jsonLd ?? []">
    <div class="nf-container nf-front">
        @if ($heading)
            <header class="nf-front__header">
                @include('public.partials.breadcrumbs', ['trail' => array_slice($trail ?? [], 0, -1)])
                <div class="nf-front__title">
                    <h1 class="nf-listing__title">{{ $heading }}</h1>
                    @isset($follow)<x-follow-button :type="$follow['type']" :id="$follow['id']" :name="$follow['name']" />@endisset
                </div>
                @if ($intro)<p class="nf-front__intro">{{ $intro }}</p>@endif
            </header>
        @else
            <h1 class="visually-hidden">{{ $title }}</h1>
        @endif

        @foreach ($sections as $section)
            @include('public.sections.'.str_replace('_', '-', $section->type->value), ['section' => $section, 'media' => $media, 'first' => $loop->first])
        @endforeach

        <x-ad slot="front" :category-id="isset($follow) && $follow['type'] === 'category' ? $follow['id'] : null" />

        @if ($list !== [])
            <section class="nf-front__list" aria-labelledby="all-stories">
                <h2 class="nf-section-heading" id="all-stories">{{ $sections === [] && $heading ? $heading : __('fronts.all_stories') }}</h2>
                <ol @class(['nf-story-list', 'nf-story-list--numbered' => $numbered ?? false]) @if ($numbered ?? false) start="{{ ($offset ?? 0) + 1 }}" @endif>
                    @foreach ($list as $story)
                        <li><x-public.story-card :story="$story" :media="$story->leadMediaId ? ($media[$story->leadMediaId] ?? null) : null" variant="row" :heading-level="3" /></li>
                    @endforeach
                </ol>
                @include('public.partials.pager', ['page' => $page, 'pages' => $pages, 'base' => $base ?? $canonical])
            </section>
        @endif
    </div>
</x-layouts.public>
