<x-layouts.auth :title="__('platform.install.services.title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.services.text') }}</p>

    @foreach ($checks as $check)
        <x-check-report :report="$check->report" :title="$check->label" :passed="__('platform.install.services.passed')" :failed="__('platform.install.services.failed')" :id="'service-'.$check->key" class="mb-3" />
    @endforeach

    <p class="form-text mb-3">{{ __('platform.install.services.later') }}</p>
    <div class="d-flex flex-column flex-sm-row gap-2">
        <a href="{{ route('install.services') }}" class="btn flex-sm-fill">{{ __('platform.install.check_again') }}</a>
        <a href="{{ route($next) }}" class="btn btn-primary flex-sm-fill">{{ __('platform.install.continue') }}</a>
    </div>
    @include('platform.install.back')
</x-layouts.auth>
