{{-- Dashboard: the day's budget. The board's counts, then what is still to come, due first. --}}
@php($tz = config('app.timezone'))
<div class="card-body py-2 border-bottom">
    <dl class="nf-dash-counts">
        @foreach (['planned', 'filed', 'published', 'unassigned'] as $count)
            <div @class(['text-warning' => $count === 'unassigned' && $counts[$count] > 0])><dt>{{ __('planning.counts.'.$count) }}</dt><dd>{{ $counts[$count] }}</dd></div>
        @endforeach
    </dl>
</div>
@if ($open === [])
    <p class="card-body text-secondary mb-0">{{ __('planning.dashboard.all_out') }}</p>
@else
    <ul class="nf-dash-list">
        @foreach ($open as $row)
            @php($item = $row['card']['item'])
            <li>
                <div class="min-w-0">
                    <a href="{{ $row['card']['story']?->editUrl ?? route('admin.planning.edit', $item) }}" class="nf-dash-list__title d-block">{{ $row['card']['story']?->headline ?? $item->title }}</a>
                    <span class="nf-dash-list__meta">
                        {{ __('planning.columns.'.$row['column']) }}
                        · @if ($item->assignee_id === $userId)<strong class="text-body">{{ __('planning.dashboard.you') }}</strong>@else{{ $item->assignee?->name ?? __('planning.dashboard.nobody') }}@endif
                    </span>
                </div>
                @if ($item->due_at)
                    <time class="nf-dash-list__figure" datetime="{{ $item->due_at->toIso8601String() }}">{{ $item->due_at->timezone($tz)->format('H:i') }}</time>
                @else
                    <span class="nf-dash-list__meta">{{ __('planning.dashboard.no_deadline') }}</span>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($more > 0)
        <p class="card-body py-2 small text-secondary mb-0 border-top">{{ trans_choice('planning.dashboard.more', $more, ['count' => $more]) }}</p>
    @endif
@endif
