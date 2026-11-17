<section class="nf-section" aria-labelledby="section-latest-{{ md5($section->title ?? '') }}">
    <h2 class="nf-section-heading" id="section-latest-{{ md5($section->title ?? '') }}">{{ $section->title ?? __('fronts.latest') }}</h2>
    <ol class="nf-timeline nf-timeline--wide">
        @foreach ($section->stories as $story)
            <li><time datetime="{{ $story->publishedAt->toIso8601String() }}">{{ $story->publishedAt->timezone(config('app.timezone'))->format('H:i') }}</time><a href="{{ $story->url }}">{{ $story->headline }}</a></li>
        @endforeach
    </ol>
</section>
