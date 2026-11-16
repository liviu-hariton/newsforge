<x-layouts.admin :title="$task->label()">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.scheduler.title') => route('admin.settings.scheduler.index'), $task->label()]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if ($task->isRunnable())
            <form method="POST" action="{{ route('admin.settings.scheduler.run', $task->runName()) }}">
                @csrf
                <button type="submit" class="btn btn-primary"><x-icon name="player-play" class="me-1" />{{ __('platform.scheduler.run_now') }}</button>
            </form>
        @endif
    </x-slot:actions>

    <x-flash />

    <div class="row row-cards mb-3">
        @foreach ([
            'total' => (int) ($summary->total ?? 0),
            'succeeded' => (int) ($summary->succeeded ?? 0),
            'failed' => (int) ($summary->failed ?? 0),
        ] as $key => $value)
            <div class="col-6 col-md-3">
                <div class="card"><div class="card-body">
                    <div class="text-secondary small">{{ __('platform.scheduler.summary.'.$key) }}</div>
                    <div class="h2 mb-0 nf-num">{{ $value }}</div>
                </div></div>
            </div>
        @endforeach
        <div class="col-6 col-md-3">
            <div class="card"><div class="card-body">
                <div class="text-secondary small">{{ __('platform.scheduler.summary.average') }}</div>
                <div class="h2 mb-0 nf-num">{{ isset($summary->average_ms) ? number_format(((float) $summary->average_ms) / 1000, 1, ',', '.').' s' : '—' }}</div>
            </div></div>
        </div>
    </div>

    <div class="card">
        @if ($runs->isEmpty())
            <div class="card-body"><x-empty-state icon="history">{{ __('platform.scheduler.no_runs') }}</x-empty-state></div>
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('platform.scheduler.started') }}</th>
                            <th scope="col">{{ __('platform.scheduler.trigger') }}</th>
                            <th scope="col" class="text-end">{{ __('platform.scheduler.duration') }}</th>
                            <th scope="col">{{ __('platform.scheduler.result') }}</th>
                            <th scope="col">{{ __('platform.scheduler.output') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <td class="nf-num text-nowrap"><time datetime="{{ $run->started_at->toIso8601String() }}">{{ $run->started_at->format('d.m.Y H:i:s') }}</time></td>
                                <td>{{ __('platform.scheduler.triggers.'.$run->trigger) }}</td>
                                <td class="text-end nf-num">{{ $run->duration_ms !== null ? number_format($run->duration_ms / 1000, 1, ',', '.').' s' : '—' }}</td>
                                <td>
                                    @if ($run->ok === true)<x-status-badge tone="success">{{ __('platform.scheduler.ok') }}</x-status-badge>
                                    @elseif ($run->ok === false)<x-status-badge tone="danger">{{ __('platform.scheduler.failed') }}</x-status-badge>
                                    @else<x-status-badge tone="pending">{{ __('platform.scheduler.running') }}</x-status-badge>@endif
                                </td>
                                <td>
                                    @if ($run->output)
                                        <details><summary>{{ __('platform.scheduler.show_output') }}</summary><pre class="mt-2 mb-0 small">{{ $run->output }}</pre></details>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-list-footer :items="$runs" />
        @endif
    </div>
</x-layouts.admin>
