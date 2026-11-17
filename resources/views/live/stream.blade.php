{{-- A live story's stream (mockups/PublicLive). Works without JavaScript: the page shows the posts; scripts add new ones without moving the reader. --}}
@php
    $time = fn ($at) => $at->timezone($tz)->format('H:i');
    $orderUrl = fn (string $order) => $url.'?order='.$order;
@endphp
<section class="nf-live" aria-labelledby="live-heading"
    @if ($live->isLive) data-nf-live="{{ route('live.updates', $article->id) }}" data-nf-live-channel="live.{{ $article->id }}" @if (config('broadcasting.default') === 'reverb') data-nf-live-realtime="1" @endif data-nf-live-last="{{ $live->newestFirst ? ($live->posts[0]->id ?? 0) : 0 }}" @endif>
    <h2 class="visually-hidden" id="live-heading">{{ __('live.public.heading') }}</h2>

    <p class="nf-live__status">
        @if ($live->updatedAt){{ __('live.public.updated', ['time' => $time($live->updatedAt)]) }} · @endif
        {{ trans_choice('live.public.count', $live->count, ['count' => $live->count]) }}
    </p>

    @if (! $live->isLive && $live->endedAt)
        <div class="nf-live__ended" role="status">
            {{ __('live.public.ended_at', ['time' => $live->endedAt->timezone($tz)->locale($locale)->translatedFormat('j M, H:i')]) }}
            @if ($live->wrapupUrl) <a href="{{ $live->wrapupUrl }}">{{ __('live.public.wrapup') }}</a>@endif
        </div>
    @endif

    @if ($live->summary !== [])
        <aside class="nf-live__summary" aria-labelledby="live-summary">
            <h3 id="live-summary">{{ __('live.public.summary') }}</h3>
            <ul>@foreach ($live->summary as $point)<li>{{ $point }}</li>@endforeach</ul>
        </aside>
    @endif

    @if ($live->keyMoments !== [])
        <nav class="nf-live__moments" aria-labelledby="live-moments">
            <h3 id="live-moments">{{ __('live.public.key_moments') }}</h3>
            <ol>
                @foreach ($live->keyMoments as $moment)
                    <li><a href="#post-{{ $moment->id }}"><time datetime="{{ $moment->publishedAt->toIso8601String() }}">{{ $time($moment->publishedAt) }}</time> {{ $moment->headline ?? \Illuminate\Support\Str::limit($moment->body, 70) }}</a></li>
                @endforeach
            </ol>
        </nav>
    @endif

    @if ($live->pinned)
        <div class="nf-live__pinned">
            <p class="nf-live__pinned-label"><x-icon name="nf-live" :size="14" class="me-1" />{{ __('live.public.pinned') }}</p>
            <ol class="nf-live__posts">@include('live.posts', ['posts' => [$live->pinned], 'url' => $url, 'pinned' => true])</ol>
        </div>
    @endif

    <div class="nf-live__order">
        <span>{{ $live->newestFirst ? __('live.public.newest_first') : __('live.public.oldest_first') }}</span>
        <a href="{{ $orderUrl($live->newestFirst ? 'oldest' : 'newest') }}#live-heading">{{ $live->newestFirst ? __('live.public.show_oldest') : __('live.public.show_newest') }}</a>
    </div>

    @if ($live->isLive && $live->newestFirst)
        <button type="button" class="nf-live__pill" data-nf-live-pill hidden aria-live="polite"></button>
    @endif

    <ol class="nf-live__posts" data-nf-live-posts>
        @include('live.posts', ['posts' => $live->posts, 'url' => $url])
    </ol>

    @if ($live->older > 0 && $live->posts !== [])
        <a class="nf-live__older" href="{{ $url.'?'.http_build_query(['order' => $live->newestFirst ? 'newest' : 'oldest', 'before' => $live->posts[count($live->posts) - 1]->id]) }}#live-heading">{{ trans_choice('live.public.older', $live->older, ['count' => $live->older]) }}</a>
    @endif
</section>
