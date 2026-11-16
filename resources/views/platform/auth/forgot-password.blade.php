<x-layouts.auth :title="__('platform.auth.forgot_title')">
    @if (session('status'))
        <x-alert tone="success">{{ session('status') }}</x-alert>
    @endif
    <p class="text-secondary">{{ __('platform.auth.forgot_intro') }}</p>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form.field name="email" type="email" :label="__('platform.auth.email')" required autocomplete="username" autofocus />
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.auth.forgot_button') }}</button>
    </form>
    <p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">{{ __('platform.auth.back_to_login') }}</a></p>
</x-layouts.auth>
