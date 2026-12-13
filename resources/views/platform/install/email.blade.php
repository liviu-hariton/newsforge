<x-layouts.auth :title="__('platform.install.mail.title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.mail.text') }}</p>

    <p class="small mb-3">
        <span class="text-secondary">{{ __('platform.install.mail.server') }}:</span>
        <code>{{ $mailer }}@if (is_string($host) && $host !== '') · {{ $host }}@endif</code>
    </p>

    @if (in_array($mailer, ['log', 'array'], true))
        <x-alert tone="warning">{{ __('platform.install.mail.log', ['mailer' => $mailer]) }}</x-alert>
    @endif

    @if (session('mail_test'))
        @if (session('mail_test.ok'))
            <x-alert tone="success">{{ session('mail_test.message') }}</x-alert>
        @else
            <x-alert tone="danger">{{ __('platform.install.mail.test_failed') }} <code class="d-block mt-1 text-break">{{ session('mail_test.message') }}</code></x-alert>
        @endif
    @endif

    <form method="POST" action="{{ route('install.email.save') }}" novalidate>
        @csrf
        <div class="row">
            <div class="col-sm-7"><x-form.field name="from_address" type="email" :label="__('platform.install.mail.from_address')" :value="$fromAddress" :help="__('platform.install.mail.from_address_help')" required maxlength="200" /></div>
            <div class="col-sm-5"><x-form.field name="from_name" :label="__('platform.install.mail.from_name')" :value="$fromName" required maxlength="120" /></div>
        </div>
        <div class="row align-items-end g-2 mb-3">
            <div class="col-sm"><x-form.field name="test_to" type="email" :label="__('platform.install.mail.test_to')" :value="$testTo" maxlength="200" /></div>
            <div class="col-sm-auto mb-3"><button type="submit" formaction="{{ route('install.email.test') }}" class="btn w-100">{{ __('platform.install.mail.send_test') }}</button></div>
        </div>
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</button>
    </form>
    @include('platform.install.back')
</x-layouts.auth>
