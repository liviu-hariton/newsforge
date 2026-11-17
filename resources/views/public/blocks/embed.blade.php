{{--
    Click-to-load embed: nothing from the other service loads until the reader
    asks for it (GDPR, no third-party scripts by default). Without JavaScript
    the link still leads to the original.
--}}
<figure class="nf-embed" data-nf-embed="{{ $url }}" data-provider="{{ $provider }}" data-load-label="{{ __('content.public.embed_load') }}">
    <div class="nf-embed__placeholder">
        <p class="nf-embed__title">{{ $title ?? __('content.public.embed_from', ['service' => __('content.embeds.'.$provider)]) }}</p>
        <p class="nf-embed__note">{{ __('content.public.embed_note', ['service' => __('content.embeds.'.$provider)]) }}</p>
        <a class="nf-embed__link" href="{{ $url }}" rel="noopener">{{ __('content.public.embed_open', ['service' => __('content.embeds.'.$provider)]) }}</a>
    </div>
</figure>
