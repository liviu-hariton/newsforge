<x-layouts.auth :title="__('platform.auth.confirm_title')">
    <p class="text-secondary">{{ __('platform.auth.confirm_intro') }}</p>
    <form method="POST" action="{{ route('password.confirm.store') }}" novalidate>
        @csrf
        <x-form.field name="password" type="password" :label="__('platform.auth.password')" required autocomplete="current-password" autofocus />
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.auth.confirm_button') }}</button>
    </form>
</x-layouts.auth>
