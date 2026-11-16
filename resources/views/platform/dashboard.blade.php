<x-layouts.admin :title="__('platform.dashboard.title')">
    <x-flash />
    @if ($schedulerStopped)
        <x-alert tone="warning">
            {{ __('platform.dashboard.scheduler_stopped') }}
            <a href="{{ route('admin.settings.scheduler.index') }}">{{ __('platform.dashboard.scheduler_link') }}</a>
        </x-alert>
    @endif
    <div class="card">
        <div class="card-body">
            <x-empty-state icon="layout-dashboard" :heading="__('platform.dashboard.empty_heading')">
                {{ __('platform.dashboard.empty_text') }}
            </x-empty-state>
        </div>
    </div>
</x-layouts.admin>
