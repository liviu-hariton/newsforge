@props(['size' => 32])
{{--
    The Newsforge lockup: the symbol (the full stop in a tile) and the wordmark,
    lowercase IBM Plex Sans SemiBold with a square verdigris period (_docs/design
    › Logo). The period is drawn by CSS, never the font's round dot.
--}}
<span {{ $attributes->class('nf-lockup') }} style="--nf-lockup-size: {{ $size }}px">
    <img class="nf-lockup__symbol nf-lockup__symbol--light" src="{{ asset('newsforge/newsforge-symbol.svg') }}" width="{{ $size }}" height="{{ $size }}" alt="">
    <img class="nf-lockup__symbol nf-lockup__symbol--dark" src="{{ asset('newsforge/newsforge-symbol-dark.svg') }}" width="{{ $size }}" height="{{ $size }}" alt="">
    <span class="nf-wordmark">newsforge</span>
</span>
