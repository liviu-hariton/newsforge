<section class="nf-section" aria-labelledby="section-opinion">
    <h2 class="nf-section-heading" id="section-opinion">{{ $section->title }}</h2>
    <div class="nf-grid nf-grid--four">
        @foreach ($section->stories as $story)
            <x-public.story-card :story="$story" variant="text" :heading-level="3" />
        @endforeach
    </div>
</section>
