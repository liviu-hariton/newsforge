<x-layouts.auth :title="__('platform.auth.reset_title')">
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.field name="email" type="email" :label="__('platform.auth.email')" :value="$request->query('email')" required autocomplete="username" />
        <x-form.field name="password" type="password" :label="__('platform.auth.new_password')" :help="__('platform.auth.password_rule')" required autocomplete="new-password" autofocus />
        <x-form.field name="password_confirmation" type="password" :label="__('platform.auth.confirm_new_password')" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.auth.reset_button') }}</button>
    </form>
</x-layouts.auth>
