<x-layouts.auth :title="__('platform.install.background.title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.background.text') }}</p>

    @php($icons = ['ok' => ['circle-check', 'text-success', 'platform.install.ok'], 'wait' => ['alert-triangle', 'text-warning', 'platform.install.warning'], 'fail' => ['circle-x', 'text-danger', 'platform.install.warning']])
    <ul class="list-unstyled mb-3">
        <li class="d-flex gap-2 py-2">
            @php($icon = $icons[$scheduler ? 'ok' : 'wait'])
            <x-icon :name="$icon[0]" :size="20" class="{{ $icon[1] }} flex-shrink-0 mt-1" :label="__($icon[2])" />
            <div class="min-w-0 flex-fill">
                <h2 class="h4 mb-1">{{ __('platform.install.background.scheduler') }}</h2>
                @if ($scheduler)
                    <p class="text-secondary mb-0">{{ __('platform.install.background.scheduler_ok') }}</p>
                @else
                    <p class="text-secondary mb-2">{{ __('platform.install.background.scheduler_missing') }}</p>
                    <pre class="mb-0 text-wrap"><code>* * * * * cd {{ $path }} && php artisan schedule:run >> /dev/null 2>&1</code></pre>
                @endif
            </div>
        </li>
        <li class="d-flex gap-2 py-2">
            @php($icon = $icons[match ($queue) { 'ok' => 'ok', 'failed' => 'fail', default => 'wait' }])
            <x-icon :name="$icon[0]" :size="20" class="{{ $icon[1] }} flex-shrink-0 mt-1" :label="__($icon[2])" />
            <div class="min-w-0 flex-fill">
                <h2 class="h4 mb-1">{{ __('platform.install.background.queue') }}</h2>
                <p @class(['text-secondary', 'mb-0' => $queue !== 'waiting', 'mb-2' => $queue === 'waiting'])>{{ __('platform.install.background.queue_'.$queue) }}</p>
                @if ($queue === 'waiting')
                    <pre class="mb-0 text-wrap"><code>cd {{ $path }} && php artisan horizon</code></pre>
                @endif
            </div>
        </li>
    </ul>

    @if ($scheduler && $queue === 'ok')
        <a href="{{ route($next) }}" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</a>
    @else
        <p class="form-text mb-3">{{ __('platform.install.background.later') }}</p>
        <div class="d-flex flex-column flex-sm-row gap-2">
            <a href="{{ route($next) }}" class="btn flex-sm-fill">{{ __('platform.install.background.skip') }}</a>
            <a href="{{ route('install.background') }}" class="btn btn-primary flex-sm-fill">{{ __('platform.install.check_again') }}</a>
        </div>
    @endif
    @include('platform.install.back')
</x-layouts.auth>
