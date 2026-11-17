<section class="nf-section" aria-labelledby="section-{{ md5($section->title ?? 'grid') }}">
    @if ($section->title)<h2 class="nf-section-heading" id="section-{{ md5($section->title) }}">{{ $section->title }}</h2>@endif
    <div class="nf-grid">
        @foreach ($section->stories as $story)
            <x-public.story-card :story="$story" :media="$story->leadMediaId ? ($media[$story->leadMediaId] ?? null) : null" variant="image" :heading-level="3" />
        @endforeach
    </div>
</section>
