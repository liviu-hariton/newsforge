<aside class="nf-factbox" @if ($title) aria-label="{{ $title }}" @endif>
    @if ($title)<h2 class="nf-factbox__title">{{ $title }}</h2>@endif
    {!! $html !!}
</aside>
