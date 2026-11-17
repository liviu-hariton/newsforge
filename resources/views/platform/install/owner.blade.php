<x-layouts.auth :title="__('platform.install.owner_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <x-flash />
    <p class="text-secondary">{{ __('platform.install.owner_text') }}</p>
    <form method="POST" action="{{ route('install.finish') }}" novalidate>
        @csrf
        <x-form.field name="name" :label="__('platform.security.name')" autocomplete="name" required autofocus />
        <x-form.field name="email" type="email" :label="__('platform.auth.email')" autocomplete="username" required />
        <x-form.field name="password" type="password" :label="__('platform.auth.password')" :help="__('platform.auth.password_rule')" autocomplete="new-password" required />
        <x-form.field name="password_confirmation" type="password" :label="__('platform.auth.confirm_new_password')" autocomplete="new-password" required />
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
</x-layouts.auth>
