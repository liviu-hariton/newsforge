<x-layouts.auth :title="__('platform.install.start_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.start_text') }}</p>
    <form method="POST" action="{{ route('install.finish') }}" novalidate>
        @csrf
        <fieldset class="mb-3">
            <legend class="form-label">{{ __('platform.install.start') }}</legend>
            <label class="form-check">
                <input class="form-check-input" type="radio" name="start" value="empty" @checked(old('start', 'empty') === 'empty')>
                <span class="form-check-label">{{ __('platform.install.start_empty') }}</span>
                <span class="form-check-description">{{ __('platform.install.start_empty_help') }}</span>
            </label>
            <label class="form-check">
                <input class="form-check-input" type="radio" name="start" value="demo" @checked(old('start') === 'demo')>
                <span class="form-check-label">{{ __('platform.install.start_demo') }}</span>
                <span class="form-check-description">{{ __('platform.install.start_demo_help') }}</span>
            </label>
        </fieldset>
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.finish') }}</button>
    </form>
    @include('platform.install.back')
</x-layouts.auth>
