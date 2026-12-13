{{-- Dashboard: the person's own stories not yet out, last changed first. --}}
@php($tz = config('app.timezone'))
<ul class="nf-dash-list">
    @foreach ($stories as $story)
        <li>
            <div class="min-w-0">
                <a href="{{ route('admin.content.articles.edit', $story) }}" class="nf-dash-list__title d-block">{{ $story->headline }}</a>
                <span class="nf-dash-list__meta d-flex flex-wrap align-items-center gap-2 mt-1">
                    <x-stage-badge :kind="$story->status->stageKind()">{{ __('content.statuses.'.$story->status->value) }}</x-stage-badge>
                    <span>{{ __('content.dashboard.updated', ['ago' => $story->updated_at->diffForHumans()]) }}</span>
                </span>
            </div>
            @if ($story->status === \App\Modules\Content\Data\ArticleStatus::Scheduled && $story->published_at)
                <time class="nf-dash-list__figure" datetime="{{ $story->published_at->toIso8601String() }}">{{ $story->published_at->timezone($tz)->translatedFormat('j M, H:i') }}</time>
            @endif
        </li>
    @endforeach
</ul>
