{{-- The demo processor's page: no money moves. Only while the demo processor is switched on. --}}
<x-layouts.public :title="__('membership.payment.demo_title')" robots="noindex, nofollow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ __('membership.payment.demo_title') }}</h1>
        <p class="nf-auth__intro">{{ __('membership.payment.demo_text') }}</p>
        <p class="nf-pay__amount">{{ \App\Support\MoneyFormat::format($payment->amount) }}</p>
        <form method="POST" action="{{ $decide }}" class="nf-auth__form">
            @csrf
            <button type="submit" name="outcome" value="paid" class="nf-button nf-button--primary nf-button--block">{{ __('membership.payment.demo_pay') }}</button>
            <button type="submit" name="outcome" value="declined" class="nf-button nf-button--outline nf-button--block" style="margin-top: .75rem">{{ __('membership.payment.demo_decline') }}</button>
        </form>
        <p class="nf-auth__note">{{ __('membership.payment.demo_note') }}</p>
    </div>
</x-layouts.public>
