@php
    $outcome = $payment?->outcome;
    $state = $outcome === \App\Modules\Membership\Data\PaymentOutcome::Paid ? 'paid' : ($outcome !== null && $outcome->isOpen() ? 'awaiting' : 'failed');
@endphp
<x-layouts.public :title="__('membership.thanks.'.$state.'_title')" robots="noindex, nofollow">
    <x-slot:head>
        @if ($state === 'awaiting')<meta http-equiv="refresh" content="5">@endif
    </x-slot:head>
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ __('membership.thanks.'.$state.'_title') }}</h1>
        <p class="nf-auth__intro" role="status">{{ __('membership.thanks.'.$state.'_text') }}</p>
        @if ($state === 'failed')
            <p><a class="nf-button nf-button--primary" href="{{ $plans }}">{{ __('membership.thanks.retry') }}</a></p>
        @else
            <p><a class="nf-button nf-button--outline" href="{{ $account }}">{{ __('membership.thanks.account') }}</a></p>
        @endif
    </div>
</x-layouts.public>
