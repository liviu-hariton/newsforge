<x-layouts.auth :title="__('platform.install.welcome_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p>{{ __('platform.install.welcome_text') }}</p>
    <p class="text-secondary">{{ __('platform.install.token_where') }}</p>
    <pre class="mb-3"><code>php artisan newsforge:install-token</code></pre>
    <p class="text-secondary small">{{ __('platform.install.token_file', ['path' => $tokenPath]) }}</p>
    <form method="POST" action="{{ route('install.token') }}" novalidate>
        @csrf
        <x-form.field name="token" :label="__('platform.install.token')" class="font-monospace" autocomplete="off" required autofocus />
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</button>
    </form>
</x-layouts.auth>
