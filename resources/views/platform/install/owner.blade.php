<x-layouts.auth :title="__('platform.install.owner_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <x-flash />
    @if ($owner)
        <x-alert tone="success">{{ __('platform.install.owner_exists', ['name' => $owner->name, 'email' => $owner->email]) }}</x-alert>
        <a href="{{ route($next) }}" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</a>
    @else
        <p class="text-secondary">{{ __('platform.install.owner_text') }}</p>
        <form method="POST" action="{{ route('install.owner.save') }}" novalidate>
            @csrf
            <x-form.field name="name" :label="__('platform.security.name')" autocomplete="name" required autofocus />
            <x-form.field name="email" type="email" :label="__('platform.auth.email')" autocomplete="username" required />
            <x-form.field name="password" type="password" :label="__('platform.auth.password')" :help="__('platform.auth.password_rule')" autocomplete="new-password" required />
            <x-form.field name="password_confirmation" type="password" :label="__('platform.auth.confirm_new_password')" autocomplete="new-password" required />
            <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.create_owner') }}</button>
        </form>
    @endif
    @include('platform.install.back')
</x-layouts.auth>
