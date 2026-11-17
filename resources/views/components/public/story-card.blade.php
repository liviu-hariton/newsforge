@props(['story', 'media' => null, 'variant' => 'image', 'headingLevel' => 3, 'sizes' => '(min-width: 992px) 400px, 100vw'])
{{--
    A story in a list or front (mockups/PublicFront): variant hero, image,
    text or compact. Genre labels appear where the genre must be named.
    @var \App\Modules\Content\Data\ArticleSummary $story
--}}
<article {{ $attributes->class(['nf-card', 'nf-card--'.$variant]) }}>
    @if ($media && in_array($variant, ['hero', 'image', 'row'], true))
        <a href="{{ $story->url }}" class="nf-card__image" tabindex="-1" aria-hidden="true">
            <x-media.picture :media="$media" :ratio="$variant === 'hero' ? 'wide' : 'card'" :sizes="$sizes" :priority="$variant === 'hero'" alt="" />
        </a>
    @endif
    <div class="nf-card__body">
        @if ($story->isLive)<span class="nf-label nf-label--live">{{ __('live.public.live') }}</span>@endif
        @if ($story->genre->isLabelled())
            <span @class(['nf-label', 'nf-label--'.$story->genre->labelStyle() => $story->genre->labelStyle()])>{{ $story->genre->label() }}</span>
        @endif
        @if ($story->isPremium)<span class="nf-label nf-label--premium">{{ __('content.public.premium_label') }}</span>@endif
        <h{{ $headingLevel }} @class(['nf-card__headline', 'nf-headline--opinion' => $story->genre === \App\Modules\Content\Data\Genre::Opinion])><a href="{{ $story->url }}">{{ $story->headline }}</a></h{{ $headingLevel }}>
        @if ($story->standfirst && in_array($variant, ['hero', 'image', 'row'], true))<p class="nf-card__standfirst">{{ $story->standfirst }}</p>@endif
        @if ($variant !== 'compact')
            <p class="nf-card__meta">
                @if ($story->authors !== []){{ collect($story->authors)->pluck('name')->join(', ') }} · @endif
                <time datetime="{{ $story->publishedAt->toIso8601String() }}">{{ $story->publishedAt->timezone(config('app.timezone'))->locale($story->locale)->translatedFormat('j M, H:i') }}</time>
            </p>
        @endif
    </div>
</article>
