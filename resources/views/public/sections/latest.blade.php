<section class="nf-section" aria-labelledby="section-latest-{{ md5($section->title ?? '') }}">
    <h2 class="nf-section-heading" id="section-latest-{{ md5($section->title ?? '') }}">{{ $section->title ?? __('fronts.latest') }}</h2>
    <ol class="nf-timeline nf-timeline--wide">
        @foreach ($section->stories as $story)
            <li><x-public.rail-time :at="$story->publishedAt" :locale="$story->locale" /><a href="{{ $story->url }}">{{ $story->headline }}</a></li>
        @endforeach
    </ol>
</section>
