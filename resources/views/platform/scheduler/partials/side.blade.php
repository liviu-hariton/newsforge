{{-- Next due times and the latest runs, beside a task's form. --}}
<section class="card mb-3" aria-labelledby="side-next">
    <div class="card-header"><h2 class="card-title" id="side-next">{{ __('platform.scheduler.next_runs') }}</h2></div>
    <ul class="list-group list-group-flush nf-num">
        @forelse ($task->nextRuns(5) as $at)
            <li class="list-group-item"><time datetime="{{ $at->toIso8601String() }}">{{ $at->translatedFormat('D, d.m.Y H:i') }}</time></li>
        @empty
            <li class="list-group-item text-secondary">—</li>
        @endforelse
    </ul>
</section>
<section class="card" aria-labelledby="side-recent">
    <div class="card-header"><h2 class="card-title" id="side-recent">{{ __('platform.scheduler.recent_runs') }}</h2></div>
    <ul class="list-group list-group-flush">
        @forelse ($recent as $run)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <time class="nf-num" datetime="{{ $run->started_at->toIso8601String() }}">{{ $run->started_at->format('d.m.Y H:i') }}</time>
                @if ($run->ok === true)<x-status-badge tone="success">{{ __('platform.scheduler.ok') }}</x-status-badge>
                @elseif ($run->ok === false)<x-status-badge tone="danger">{{ __('platform.scheduler.failed') }}</x-status-badge>
                @else<x-status-badge tone="pending">{{ __('platform.scheduler.running') }}</x-status-badge>@endif
            </li>
        @empty
            <li class="list-group-item text-secondary">{{ __('platform.scheduler.never') }}</li>
        @endforelse
    </ul>
</section>
