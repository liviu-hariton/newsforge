{{-- Dashboard: the next stories the scheduler publishes, with their time on the newsroom's clock. --}}
@php($tz = config('app.timezone'))
<ul class="nf-dash-list">
    @foreach ($stories as $story)
        <li>
            <div class="min-w-0">
                <a href="{{ route('admin.content.articles.edit', $story) }}" class="nf-dash-list__title d-block">{{ $story->headline }}</a>
                @if ($story->is_embargo)<span class="nf-dash-list__meta">{{ __('content.dashboard.embargoed') }}</span>@endif
            </div>
            <time class="nf-dash-list__figure" datetime="{{ $story->published_at?->toIso8601String() }}">{{ $story->published_at?->timezone($tz)->isToday() ? $story->published_at->timezone($tz)->format('H:i') : $story->published_at?->timezone($tz)->translatedFormat('j M, H:i') }}</time>
        </li>
    @endforeach
</ul>
