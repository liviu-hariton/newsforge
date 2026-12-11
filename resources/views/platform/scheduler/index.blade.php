<x-layouts.admin :title="__('platform.scheduler.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.scheduler.title')]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.settings.scheduler.pause') }}" class="d-inline">
            @csrf
            <input type="hidden" name="paused" value="{{ $paused ? 0 : 1 }}">
            <button type="submit" class="btn">
                <x-icon :name="$paused ? 'player-play' : 'player-pause'" class="me-1" />{{ $paused ? __('platform.scheduler.resume') : __('platform.scheduler.pause') }}
            </button>
        </form>
        <a href="{{ route('admin.settings.scheduler.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('platform.scheduler.create') }}</a>
    </x-slot:actions>

    <x-flash />
    @error('task')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    @if ($paused)
        <x-alert tone="warning">{{ __('platform.scheduler.paused_text') }}</x-alert>
    @endif
    @unless ($alive)
        <x-alert tone="warning">
            {{ $heartbeat ? __('platform.scheduler.heartbeat_stale', ['ago' => $heartbeat->diffForHumans()]) : __('platform.scheduler.heartbeat_never') }}
            <code class="d-block mt-1">* * * * * cd {{ \App\Modules\Platform\Scheduler\Heartbeat::appPath() }} &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code>
        </x-alert>
    @endunless
    @if ($late > 0)
        <x-alert tone="warning">{{ trans_choice('platform.scheduler.late_count', $late, ['count' => $late]) }}</x-alert>
    @endif

    @foreach ($groups as $group => $rows)
        <section class="card mb-3" aria-labelledby="group-{{ $loop->index }}">
            <div class="card-header"><h2 class="card-title" id="group-{{ $loop->index }}">{{ $group }}</h2></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('platform.scheduler.task') }}</th>
                            <th scope="col">{{ __('platform.scheduler.schedule') }}</th>
                            <th scope="col">{{ __('platform.scheduler.next_run') }}</th>
                            <th scope="col">{{ __('platform.scheduler.last_run') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as ['task' => $task, 'last' => $last, 'late' => $isLate])
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $task->label() }}</div>
                                    <div class="text-secondary small font-monospace">{{ $task->commandLine() }}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if (! $task->is_enabled)<x-status-badge>{{ __('platform.scheduler.off') }}</x-status-badge>@endif
                                        @if ($isLate)<x-status-badge tone="warning">{{ __('platform.scheduler.late') }}</x-status-badge>@endif
                                        @if ($task->isCustomised())<x-status-badge tone="info" icon="pencil">{{ __('platform.scheduler.customised') }}</x-status-badge>@endif
                                        @if (! $task->isRunnable())<x-status-badge tone="danger">{{ __('platform.scheduler.cannot_run') }}</x-status-badge>@endif
                                    </div>
                                </td>
                                <td>
                                    <div>{{ \App\Modules\Platform\Scheduler\CronDescriber::describe($task->cron_expression) }}</div>
                                    <div class="text-secondary small font-monospace">{{ $task->cron_expression }}@if ($task->timezone) · {{ $task->timezone }}@endif</div>
                                </td>
                                <td class="nf-num">
                                    @if ($next = $task->nextRunAt())
                                        <time datetime="{{ $next->toIso8601String() }}">{{ $next->format('d.m.Y H:i') }}</time>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($last)
                                        <div class="nf-num"><time datetime="{{ $last->started_at->toIso8601String() }}" title="{{ $last->started_at->format('d.m.Y H:i:s') }}">{{ $last->started_at->diffForHumans() }}</time></div>
                                        @if ($last->ok === true)
                                            <x-status-badge tone="success">{{ __('platform.scheduler.ok') }}</x-status-badge>
                                        @elseif ($last->ok === false)
                                            <x-status-badge tone="danger">{{ __('platform.scheduler.failed') }}</x-status-badge>
                                        @else
                                            <x-status-badge tone="pending">{{ __('platform.scheduler.running') }}</x-status-badge>
                                        @endif
                                    @else
                                        <span class="text-secondary">{{ __('platform.scheduler.never') }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($task->isRunnable())
                                        <form method="POST" action="{{ route('admin.settings.scheduler.run', $task->runName()) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.scheduler.run_now') }}" aria-label="{{ __('platform.scheduler.run_now_named', ['task' => $task->label()]) }}"><x-icon name="player-play" /></button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.settings.scheduler.runs', $task->runName()) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.scheduler.history') }}" aria-label="{{ __('platform.scheduler.history_named', ['task' => $task->label()]) }}"><x-icon name="history" /></a>
                                    <a href="{{ $task->isBuiltIn() ? route('admin.settings.scheduler.built-in.edit', $task->runName()) : route('admin.settings.scheduler.edit', $task) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.edit') }}" aria-label="{{ __('platform.edit_named', ['name' => $task->label()]) }}"><x-icon name="pencil" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</x-layouts.admin>
