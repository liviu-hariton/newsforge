<x-layouts.auth :title="__('platform.install.environment_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.environment_text') }}</p>

    @foreach ($areas as $area => $checks)
        <h2 class="h4 mt-4 mb-2">{{ __('platform.install.areas.'.$area) }}</h2>
        <ul class="list-unstyled mb-0">
            @foreach ($checks as $check)
                <li class="d-flex gap-2 py-1">
                    @if ($check->ok)
                        <x-icon name="circle-check" :size="20" class="text-success flex-shrink-0" :label="__('platform.install.ok')" />
                    @elseif ($check->level->value === 'fail')
                        <x-icon name="circle-x" :size="20" class="text-danger flex-shrink-0" :label="__('platform.install.blocking')" />
                    @else
                        <x-icon name="alert-triangle" :size="20" class="text-warning flex-shrink-0" :label="__('platform.install.warning')" />
                    @endif
                    <div>
                        <div>{{ $check->label }}</div>
                        @unless ($check->ok)<div class="text-secondary small">{{ $check->hint }}</div>@endunless
                    </div>
                </li>
            @endforeach
        </ul>
    @endforeach

    <div class="mt-4">
        @if ($blocked)
            <x-alert tone="danger">{{ __('platform.install.blocked') }}</x-alert>
            <a href="{{ route('install.environment') }}" class="btn w-100">{{ __('platform.install.check_again') }}</a>
        @else
            <a href="{{ route('install.database') }}" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</a>
        @endif
    </div>
</x-layouts.auth>
