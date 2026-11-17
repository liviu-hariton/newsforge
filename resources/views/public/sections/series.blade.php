@php($id = 'section-series-'.md5($section->title ?? ''))
<section class="nf-section nf-series" aria-labelledby="{{ $id }}">
    <h2 class="nf-section-heading" id="{{ $id }}">{{ $section->title }}</h2>
    <ol class="nf-series__list">
        @foreach ($section->stories as $story)
            <li>
                @if ($section->isSeries)<span class="nf-series__part">{{ __('fronts.part', ['number' => $loop->iteration]) }}</span>@endif
                <a href="{{ $story->url }}">{{ $story->headline }}</a>
            </li>
        @endforeach
    </ol>
    @if ($section->linkUrl)<a class="nf-section__more" href="{{ $section->linkUrl }}">{{ $section->linkLabel }}</a>@endif
</section>
