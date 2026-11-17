{{-- The lead row (mockups/ScreenHome): main story, secondary stories, the latest rail. --}}
@php($hero = $section->stories[0] ?? null)
@php($secondary = array_slice($section->stories, 1))
<section class="nf-lead" aria-label="{{ $section->title ?? __('fronts.slots.lead') }}">
    @if ($hero)
        <x-public.story-card class="nf-lead__hero" :story="$hero" :media="$hero->leadMediaId ? ($media[$hero->leadMediaId] ?? null) : null" variant="hero" :heading-level="2" sizes="(min-width: 992px) 640px, 100vw" />
    @endif
    @if ($secondary !== [])
        <div class="nf-lead__secondary">
            @foreach ($secondary as $story)
                <x-public.story-card :story="$story" variant="text" :heading-level="2" />
            @endforeach
        </div>
    @endif
    @if ($section->rail !== [])
        <aside class="nf-lead__rail" aria-labelledby="lead-latest">
            <h2 class="nf-rail__heading" id="lead-latest">{{ __('fronts.latest') }}</h2>
            <ol class="nf-timeline">
                @foreach ($section->rail as $story)
                    <li><time datetime="{{ $story->publishedAt->toIso8601String() }}">{{ $story->publishedAt->timezone(config('app.timezone'))->format('H:i') }}</time><a href="{{ $story->url }}">{{ $story->headline }}</a></li>
                @endforeach
            </ol>
        </aside>
    @endif
</section>
