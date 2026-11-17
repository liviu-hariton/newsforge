{{-- A gallery: portrait crops in a scrollable row; every image keeps its caption and credit. --}}
@if ($items !== [])
    <figure class="nf-gallery" aria-label="{{ __('content.public.gallery', ['count' => count($items)]) }}">
        <ul class="nf-gallery__list">
            @foreach ($items as $item)
                <li class="nf-gallery__item">
                    <x-media.picture :media="$item" ratio="portrait" sizes="(min-width: 992px) 340px, 80vw" />
                    @if ($item->caption || $item->credit)
                        <p class="nf-figure__caption">{{ $item->caption }} @if ($item->credit)<span class="nf-figure__credit">{{ $item->credit }}</span>@endif</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </figure>
@endif
