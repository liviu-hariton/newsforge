{{-- Where an author's listing stands, in a sentence. --}}
@php
    $decision = $listing->decisions->whereIn('action', ['rejected', 'removed'])->first();
    $due = $listing->toPay();
@endphp
@switch($listing->status)
    @case('unconfirmed'){{ __('listings.guest.unconfirmed') }}@break
    @case('pending'){{ __('listings.account.notes.pending') }}@break
    @case('awaiting_payment'){{ $due ? __('listings.account.notes.awaiting_payment', ['amount' => \App\Support\MoneyFormat::format($due->money(), $locale)]) : '' }}@break
    @case('published'){{ $listing->expires_at ? __('listings.account.notes.published', ['date' => $listing->expires_at->timezone(config('app.timezone'))->locale($locale)->translatedFormat('j F Y')]) : '' }}@if ($due) {{ __('listings.account.notes.renewal_waits') }}@endif @break
    @case('expired'){{ __('listings.account.notes.expired') }}@if ($due) {{ __('listings.account.notes.renewal_waits') }}@endif @break
    @case('withdrawn'){{ __('listings.account.notes.withdrawn') }}@break
    @default
        @if ($decision){{ __('listings.account.notes.'.$listing->status, ['category' => __('listings.categories.'.$decision->category), 'reference' => $decision->id]) }}@endif
@endswitch
