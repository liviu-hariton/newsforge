<x-layouts.auth :title="__('platform.auth.challenge_title')">
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <form method="POST" action="{{ route('two-factor.login.store') }}" novalidate>
            @csrf
            <div x-show="! recovery">
                <p class="text-secondary">{{ __('platform.auth.challenge_intro') }}</p>
                <x-form.field name="code" :label="__('platform.auth.challenge_code')" inputmode="numeric" autocomplete="one-time-code" class="nf-num" autofocus x-bind:disabled="recovery" />
            </div>
            <div x-show="recovery" x-cloak>
                <p class="text-secondary">{{ __('platform.auth.recovery_intro') }}</p>
                <x-form.field name="recovery_code" :label="__('platform.auth.recovery_code')" autocomplete="one-time-code" class="font-monospace" x-bind:disabled="! recovery" />
            </div>
            <button type="submit" class="btn btn-primary w-100 mb-3">{{ __('platform.auth.challenge_button') }}</button>
        </form>
        <button type="button" class="btn btn-ghost-secondary w-100" x-on:click="recovery = ! recovery">
            <span x-show="! recovery">{{ __('platform.auth.use_recovery') }}</span>
            <span x-show="recovery" x-cloak>{{ __('platform.auth.use_app') }}</span>
        </button>
    </div>
</x-layouts.auth>
