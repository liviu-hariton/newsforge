@php
    $tone = ['queued' => 'pending', 'running' => 'info', 'done' => 'success', 'failed' => 'danger', 'cancelled' => 'neutral'][$run->status] ?? 'neutral';
    $number = static fn (int $n): string => number_format($n, 0, ',', '.');
    $percent = $run->total > 0 ? (int) floor(min(100, $run->processed / $run->total * 100)) : ($run->status === 'done' ? 100 : 0);
    $from = $run->site !== null && ! str_starts_with($run->site, 'wxr-') ? preg_replace('~^https?://~', '', $run->site) : __('import.admin.export_file');
    $stage = $run->status === 'queued' ? __('import.admin.queued_text') : __('import.admin.stages.'.$run->stage, ['done' => $number($run->processed), 'total' => $number($run->total)]);
@endphp
<x-layouts.admin :title="__('import.admin.run_title', ['id' => $run->id])">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('import.admin.title') => route('admin.import.index'), '#'.$run->id]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $from }}</x-slot:subtitle>

    <x-flash />

    <div id="import-progress" @if ($run->isActive()) data-nf-refresh @endif>
        @if ($run->status === 'failed')
            <x-alert tone="danger">{{ __('import.errors.'.($run->error ?? 'unexpected')) }}</x-alert>
        @endif

        <div class="row row-cards">
            <div class="col-12 col-xl-8">
                <section class="card" aria-labelledby="import-progress-title">
                    <div class="card-header d-flex align-items-center gap-2">
                        <h2 class="card-title me-auto" id="import-progress-title">{{ __('import.admin.progress') }}</h2>
                        <x-status-badge :tone="$tone">{{ __('import.statuses.'.$run->status) }}</x-status-badge>
                    </div>
                    <div class="card-body">
                        <p class="mb-2" role="status">{{ $run->isActive() || $run->status === 'done' ? $stage : __('import.statuses.'.$run->status) }}</p>
                        <div class="progress progress-sm mb-4" role="progressbar" aria-label="{{ __('import.admin.progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                            <div class="progress-bar @if ($run->isActive()) progress-bar-striped progress-bar-animated @endif" style="width: {{ $percent }}%"></div>
                        </div>

                        <dl class="nf-import-counts">
                            @foreach (\App\Modules\Import\Models\ImportRun::COUNTS as $key)
                                <div>
                                    <dt>{{ __('import.counts.'.$key) }}</dt>
                                    <dd class="nf-num">{{ $number($run->counts[$key] ?? 0) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                    <div class="card-footer d-flex flex-wrap align-items-center gap-2">
                        <span class="text-secondary small me-auto">
                            @if ($starter)
                                {{ __('import.admin.started_by', ['name' => $starter]) }} ·
                            @endif
                            <time datetime="{{ $run->created_at?->toIso8601String() }}">{{ $run->created_at?->isoFormat('D MMM YYYY, HH:mm') }}</time>
                            @if ($run->started_at && $run->finished_at)
                                · {{ __('import.admin.duration', ['time' => $run->started_at->diffForHumans($run->finished_at, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2])]) }}
                            @endif
                        </span>
                        @if ($run->isActive())
                            <form method="POST" action="{{ route('admin.import.cancel', $run) }}" data-confirm="{{ __('import.admin.cancel_confirm') }}" data-confirm-button="{{ __('import.admin.cancel') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger">{{ __('import.admin.cancel') }}</button>
                            </form>
                        @elseif (($run->counts['posts'] ?? 0) > 0 && Route::has('admin.content.articles.index'))
                            <a class="btn" href="{{ route('admin.content.articles.index') }}">{{ __('import.admin.see_stories') }}</a>
                        @endif
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-4">
                <section class="card" aria-labelledby="import-warnings">
                    <div class="card-header"><h2 class="card-title" id="import-warnings">{{ __('import.admin.warnings') }}</h2></div>
                    @if ($run->warnings === [])
                        <div class="card-body"><p class="text-secondary mb-0">{{ __('import.admin.no_warnings') }}</p></div>
                    @else
                        <div class="card-body pb-0"><p class="form-text mt-0">{{ __('import.admin.warnings_help', ['count' => count($run->warnings)]) }}</p></div>
                        <ul class="list-group list-group-flush nf-import-warnings" tabindex="0" aria-labelledby="import-warnings">
                            @foreach (array_reverse($run->warnings) as $warning)
                                <li class="list-group-item small text-break">{{ $warning }}</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-layouts.admin>
