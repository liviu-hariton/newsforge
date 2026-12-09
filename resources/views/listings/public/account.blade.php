@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
    $tone = ['published' => 'success', 'pending' => 'neutral', 'awaiting_payment' => 'warning', 'rejected' => 'danger', 'removed' => 'danger', 'expired' => 'neutral', 'withdrawn' => 'neutral'];
@endphp
<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    @if ($types !== [])
        <div class="nf-mylistings__new">
            @foreach ($types as $type)
                <a class="nf-button nf-button--outline" href="{{ $listingPages->url('account', $locale, 'new/'.$type) }}"><x-icon name="plus" :size="18" />{{ __('listings.account.new.'.$type) }}</a>
            @endforeach
        </div>
    @endif

    @if ($listings->isEmpty())
        <p class="nf-account__empty">{{ __('listings.account.empty') }}</p>
    @else
        <ul class="nf-account__stories nf-mylistings">
            @foreach ($listings as $listing)
                @php($decision = $listing->decisions->whereIn('action', ['rejected', 'removed'])->first())
                <li class="nf-mylisting">
                    <div class="nf-mylisting__main">
                        <p class="nf-mylisting__kind">{{ __('listings.types.'.$listing->type) }} · L-{{ $listing->id }}</p>
                        <h2 class="nf-mylisting__title">
                            @if (in_array($listing->status, ['published', 'expired', 'pending', 'awaiting_payment', 'rejected'], true))<a href="{{ $listingPages->show($listing) }}">{{ $listing->title }}</a>@else{{ $listing->title }}@endif
                        </h2>
                        <p class="nf-mylisting__note">
                            @switch($listing->status)
                                @case('pending'){{ __('listings.account.notes.pending') }}@break
                                @case('awaiting_payment'){{ __('listings.account.notes.awaiting_payment', ['amount' => MoneyFormat::format($listing->due(), $locale)]) }}@break
                                @case('published'){{ $listing->expires_at ? __('listings.account.notes.published', ['date' => $listing->expires_at->timezone($tz)->locale($locale)->translatedFormat('j F Y')]) : '' }}@break
                                @case('expired'){{ __('listings.account.notes.expired') }}@break
                                @case('withdrawn'){{ __('listings.account.notes.withdrawn') }}@break
                                @default
                                    @if ($decision){{ __('listings.account.notes.'.$listing->status, ['category' => __('listings.categories.'.$decision->category), 'reference' => $decision->id]) }}@endif
                            @endswitch
                        </p>
                        <div class="nf-mylisting__actions">
                            @if ($listing->status === 'awaiting_payment')
                                <form method="POST" action="{{ $listingPages->url('account', $locale, $listing->id.'/pay') }}">@csrf<button type="submit" class="nf-button nf-button--primary">{{ __('listings.account.pay', ['amount' => MoneyFormat::format($listing->due(), $locale)]) }}</button></form>
                            @endif
                            @if (in_array($listing->id, $renewable, true))
                                <form method="POST" action="{{ $listingPages->url('account', $locale, $listing->id.'/renew') }}">@csrf<button type="submit" class="nf-button nf-button--outline">{{ __('listings.account.renew') }}</button></form>
                            @endif
                            @if (in_array($listing->status, $editable, true))
                                <a class="nf-link-button" href="{{ $listingPages->url('account', $locale, $listing->id.'/edit') }}">{{ __('listings.account.edit') }}</a>
                            @endif
                            @if (in_array($listing->status, ['pending', 'awaiting_payment', 'published'], true))
                                <form method="POST" action="{{ $listingPages->url('account', $locale, $listing->id.'/withdraw') }}" data-confirm="{{ __('listings.account.withdraw_confirm') }}" data-confirm-button="{{ __('listings.account.withdraw') }}">@csrf<button type="submit" class="nf-link-button">{{ __('listings.account.withdraw') }}</button></form>
                            @endif
                        </div>
                    </div>
                    <span @class(['nf-state', 'nf-state--'.($tone[$listing->status] ?? 'neutral')])>{{ __('listings.statuses.'.$listing->status) }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-audience.account>
