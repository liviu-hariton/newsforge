{{-- An image in the article body, with its caption and credit. --}}
@if ($media)
    <figure class="nf-figure">
        <x-media.picture :media="$media" :ratio="$ratio === 'original' ? 'wide' : $ratio" sizes="(min-width: 992px) 680px, 100vw" />
        @php($text = $caption ?? $media->caption)
        @if ($text || $media->credit || $media->isAiGenerated)
            <figcaption class="nf-figure__caption">
                @if ($text){{ $text }}@endif
                @if ($media->credit)<span class="nf-figure__credit">{{ $media->credit }}</span>@endif
                @if ($media->isAiGenerated)<span class="nf-label nf-label--ai">{{ __('content.public.ai_image') }}</span>@endif
            </figcaption>
        @endif
    </figure>
@endif
