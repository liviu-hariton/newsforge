@props(['media', 'ratio' => 'wide', 'sizes' => '100vw', 'loading' => 'lazy', 'priority' => false, 'alt' => null])
{{--
    A responsive image from the library: AVIF and WebP for the ratio, a fixed
    aspect ratio and width/height so nothing shifts (_docs/design › Images).
    <x-media.picture :media="$lead" ratio="wide" sizes="(min-width: 992px) 680px, 100vw" priority />
--}}
@php
    /** @var \App\Modules\Media\Data\MediaData $media */
    $width = match ($ratio) { 'square' => 400, 'card' => 800, 'portrait' => 1080, default => 1600 };
    $height = \App\Modules\Media\Support\Ratios::height($ratio, $width);
    $src = $media->fallbacks[$ratio] ?? $media->originalUrl;
@endphp
@if ($src)
    <picture {{ $attributes->class(['nf-picture', 'nf-picture--'.$ratio]) }}>
        @foreach ($media->sources[$ratio] ?? [] as $source)
            <source type="{{ $source->type }}" srcset="{{ $source->srcset }}" sizes="{{ $sizes }}">
        @endforeach
        <img src="{{ $src }}" width="{{ $width }}" height="{{ $height }}" alt="{{ $alt ?? $media->alt ?? '' }}"
             @if ($priority) fetchpriority="high" @else loading="{{ $loading }}" @endif decoding="async">
    </picture>
@endif
