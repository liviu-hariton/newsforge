<x-layouts.auth :title="__('platform.install.database_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    @error('database')<x-alert tone="danger">{{ __('platform.install.migrate_failed') }} <code class="d-block mt-1">{{ $message }}</code></x-alert>@enderror

    @if ($pending === 0)
        <x-alert tone="success">{{ __('platform.install.database_ready') }}</x-alert>
        <a href="{{ route('install.owner') }}" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</a>
    @else
        <p>{{ $pending > 0 ? trans_choice('platform.install.pending', $pending, ['count' => $pending]) : __('platform.install.database_new') }}</p>
        <p class="text-secondary small">{{ __('platform.install.database_text') }}</p>
        <form method="POST" action="{{ route('install.migrate') }}">
            @csrf
            <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.migrate') }}</button>
        </form>
    @endif
</x-layouts.auth>
