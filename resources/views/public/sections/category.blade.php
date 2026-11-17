{{-- One section of the site: a lead story, headlines and the link to the section (3 + 2 + 1). --}}
@php($id = 'section-cat-'.md5($section->title ?? ''))
@php($first = $section->stories[0])
<section class="nf-section nf-category-block" aria-labelledby="{{ $id }}">
    <h2 class="nf-section-heading nf-section-heading--link" id="{{ $id }}">
        @if ($section->linkUrl)<a href="{{ $section->linkUrl }}">{{ $section->title }}</a>@else{{ $section->title }}@endif
    </h2>
    <div class="nf-category-block__grid">
        <x-public.story-card :story="$first" :media="$first->leadMediaId ? ($media[$first->leadMediaId] ?? null) : null" variant="image" :heading-level="3" />
        @foreach (array_slice($section->stories, 1) as $story)
            <x-public.story-card :story="$story" :variant="$loop->remaining === 0 ? 'compact' : 'text'" :heading-level="3" />
        @endforeach
    </div>
    @if ($section->linkUrl)<a class="nf-section__more" href="{{ $section->linkUrl }}">{{ $section->linkLabel }}</a>@endif
</section>
