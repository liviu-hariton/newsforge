{{-- The developing story this story belongs to: the latest others in it, then the whole timeline. --}}
@php($tz = config('app.timezone'))
<aside class="nf-storyline-box" aria-labelledby="storyline-title">
    <p class="nf-storyline-box__kicker">{{ $box->active ? __('storylines.public.developing') : __('storylines.public.storyline') }}</p>
    <h2 class="nf-storyline-box__title" id="storyline-title"><a href="{{ $box->url }}">{{ $box->title }}</a></h2>
    <ol class="nf-storyline-box__list">
        @foreach ($box->latest as $story)
            <li>
                <time datetime="{{ $story->publishedAt->toAtomString() }}">{{ $story->publishedAt->timezone($tz)->translatedFormat('j M, H:i') }}</time>
                <a href="{{ $story->url }}">{{ $story->headline }}</a>
            </li>
        @endforeach
    </ol>
    <a class="nf-storyline-box__more" href="{{ $box->url }}">{{ trans_choice('storylines.public.all', $box->total, ['count' => $box->total]) }}</a>
</aside>
