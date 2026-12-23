@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
    $date = static fn ($at): string => $at?->timezone($tz)->locale($locale)->translatedFormat('j F Y') ?? '';
    $tone = ['published' => 'success', 'unconfirmed' => 'warning', 'awaiting_payment' => 'warning', 'rejected' => 'danger', 'removed' => 'danger'];
    $paid = $listing->orders->whereNotNull('paid_at');
@endphp
{{-- A listing sent without an account, from the link in its e-mails: confirm it, see where it stands, change it, pay, take it down. --}}
<x-layouts.public :title="$title" robots="noindex, nofollow">
    <div class="nf-container nf-guest">
        <h1 class="nf-account__title">{{ $title }}</h1>
        @include('audience.partials.flash')

        <section class="nf-guest__listing" aria-labelledby="listing-title">
            <div class="nf-mylisting">
                <div class="nf-mylisting__main">
                    <p class="nf-mylisting__kind">{{ __('listings.types.'.$listing->type) }} · L-{{ $listing->id }}@if ($listing->plan) · {{ $listing->plan->nameIn($locale) }}@endif</p>
                    <h2 class="nf-mylisting__title" id="listing-title">@if (in_array($listing->status, ['removed', 'withdrawn'], true)){{ $listing->title }}@else<a href="{{ $listingPages->show($listing) }}">{{ $listing->title }}</a>@endif</h2>
                    <p class="nf-mylisting__note">@include('listings.public.partials.note')</p>
                </div>
                <span @class(['nf-state', 'nf-state--'.($tone[$listing->status] ?? 'neutral')])>{{ __('listings.statuses.'.$listing->status) }}</span>
            </div>
            <div class="nf-mylisting__actions">
                @if ($listing->status === 'unconfirmed')
                    <form method="POST" action="{{ $manage }}/confirm">@csrf<button type="submit" class="nf-button nf-button--primary">{{ __('listings.guest.confirm') }}</button></form>
                @endif
                @include('listings.public.partials.actions', ['base' => $manage, 'canRenew' => $renewable])
            </div>
        </section>

        @if ($paid->isNotEmpty())
            <h2 class="nf-guest__heading">{{ __('listings.guest.payments') }}</h2>
            <ul class="nf-guest__orders">
                @foreach ($paid as $order)<li><span>{{ $order->plan_name }}, {{ $date($order->paid_at) }}</span><span>{{ MoneyFormat::format($order->money(), $locale) }}</span></li>@endforeach
                @foreach ($invoices as $invoice)<li><a href="{{ $manage }}/invoice/{{ $invoice->id }}">{{ __('listings.guest.invoice', ['number' => $invoice->label]) }}</a><span>{{ MoneyFormat::format($invoice->amount, $locale) }}</span></li>@endforeach
            </ul>
        @endif

        @if ($listing->status !== 'unconfirmed')
            <p class="nf-auth__note">{{ __('listings.guest.keep_link') }}</p>
        @endif
        @if ($again && in_array($listing->status, ['expired', 'withdrawn', 'removed', 'rejected'], true))<p><a href="{{ $again }}">{{ __('listings.public.submit.'.$listing->type) }}</a></p>@endif
    </div>
</x-layouts.public>
