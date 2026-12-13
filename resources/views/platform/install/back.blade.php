{{-- The way back to the previous step; nothing is lost, every step can be saved again. --}}
@if ($back)
    <a href="{{ route($back) }}" class="btn btn-link w-100 mt-2">{{ __('platform.install.back') }}</a>
@endif
