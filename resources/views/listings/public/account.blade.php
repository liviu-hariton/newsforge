@php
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
                <li class="nf-mylisting">
                    <div class="nf-mylisting__main">
                        <p class="nf-mylisting__kind">{{ __('listings.types.'.$listing->type) }} · L-{{ $listing->id }}</p>
                        <h2 class="nf-mylisting__title">
                            @if (in_array($listing->status, ['published', 'expired', 'pending', 'awaiting_payment', 'rejected'], true))<a href="{{ $listingPages->show($listing) }}">{{ $listing->title }}</a>@else{{ $listing->title }}@endif
                        </h2>
                        <p class="nf-mylisting__note">@include('listings.public.partials.note')</p>
                        <div class="nf-mylisting__actions">
                            @include('listings.public.partials.actions', ['base' => $listingPages->url('account', $locale, (string) $listing->id), 'canRenew' => in_array($listing->id, $renewable, true)])
                        </div>
                    </div>
                    <span @class(['nf-state', 'nf-state--'.($tone[$listing->status] ?? 'neutral')])>{{ __('listings.statuses.'.$listing->status) }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-audience.account>
