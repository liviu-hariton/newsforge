<x-layouts.auth :title="__('platform.auth.login_title')">
    @if (session('status'))
        <x-alert tone="success">{{ session('status') }}</x-alert>
    @endif
    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf
        <x-form.field name="email" type="email" :label="__('platform.auth.email')" required autocomplete="username" autofocus />
        <x-form.field name="password" type="password" :label="__('platform.auth.password')" required autocomplete="current-password" />
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <x-form.checkbox name="remember" :label="__('platform.auth.remember')" flush />
            <a href="{{ route('password.request') }}">{{ __('platform.auth.forgot_link') }}</a>
        </div>
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.auth.login_button') }}</button>
    </form>
</x-layouts.auth>
