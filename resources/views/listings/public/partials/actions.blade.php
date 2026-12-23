{{-- What an author can do with a listing now. $base: the address its actions hang from; $editUrl: its form. --}}
@php($due = $listing->toPay())
@if ($due)
    <form method="POST" action="{{ $base }}/pay">@csrf<button type="submit" class="nf-button nf-button--primary">{{ __($due->renewal ? 'listings.account.pay_renewal' : 'listings.account.pay', ['amount' => \App\Support\MoneyFormat::format($due->money(), $locale)]) }}</button></form>
@endif
@if ($canRenew)
    @if ($due)<a class="nf-link-button" href="{{ $base }}/renew">{{ __('listings.account.other_plan') }}</a>@else<a class="nf-button nf-button--outline" href="{{ $base }}/renew">{{ __('listings.account.renew') }}</a>@endif
@endif
@if (in_array($listing->status, \App\Modules\Listings\Actions\ReviseListing::EDITABLE, true))
    <a class="nf-link-button" href="{{ $base }}/edit">{{ __('listings.account.edit') }}</a>
@endif
@if (in_array($listing->status, \App\Modules\Listings\Actions\WithdrawListing::WITHDRAWABLE, true))
    <form method="POST" action="{{ $base }}/withdraw" data-confirm="{{ __($listing->status === 'unconfirmed' ? 'listings.guest.delete_confirm' : 'listings.account.withdraw_confirm') }}" data-confirm-button="{{ __($listing->status === 'unconfirmed' ? 'listings.guest.delete' : 'listings.account.withdraw') }}">@csrf<button type="submit" class="nf-link-button">{{ __($listing->status === 'unconfirmed' ? 'listings.guest.delete' : 'listings.account.withdraw') }}</button></form>
@endif
