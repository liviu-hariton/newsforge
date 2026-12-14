{{-- A member's gift link for this story (mockups/PublicPaywall family): one calm box under the text, the link ready to copy. --}}
<aside class="nf-gift" id="gift" aria-labelledby="gift-heading">
    <h2 class="nf-gift__heading" id="gift-heading">{{ __('membership.gift.heading') }}</h2>
    @if ($link)
        <p>{{ __('membership.gift.ready') }}</p>
        <div class="nf-gift__link">
            <label class="visually-hidden" for="gift-link">{{ __('membership.gift.link_label') }}</label>
            <input class="nf-gift__input" id="gift-link" type="text" value="{{ $link }}" readonly data-nf-select>
            <button class="nf-button nf-button--outline" type="button" data-nf-copy="#gift-link" data-copied="{{ __('membership.gift.copied') }}" hidden>{{ __('membership.gift.copy') }}</button>
        </div>
    @elseif ($noneLeft || $allowance->remaining() === 0)
        <p role="status">{{ __('membership.gift.none_left') }}</p>
    @else
        <p>{{ __('membership.gift.text', ['days' => \App\Modules\Membership\Access\DatabaseGiftLinks::DAYS]) }}</p>
        <form method="POST" action="{{ route('membership.gift', $articleId) }}">
            @csrf
            <button class="nf-button nf-button--outline" type="submit">{{ __('membership.gift.button') }}</button>
        </form>
    @endif
    <p class="nf-gift__count">{{ trans_choice('membership.gift.left', $allowance->remaining(), ['count' => $allowance->remaining(), 'limit' => $allowance->limit]) }}</p>
</aside>
