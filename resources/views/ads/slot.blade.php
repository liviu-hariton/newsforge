@php $campaign = $placement->campaign; @endphp
<aside class="nf-ad nf-ad--{{ $placement->slot->value }}" aria-label="{{ __('ads.label') }}">
    <p class="nf-ad__label">{{ $campaign?->kind === 'house' ? __('ads.label_house') : __('ads.label') }}@if ($campaign) · {{ $campaign->advertiser }}@endif</p>
    @if ($campaign)
        <a href="{{ route('ads.click', $campaign->id) }}" class="nf-ad__card" rel="sponsored noopener">
            @if ($image && $image->has('card'))<x-media.picture :media="$image" ratio="card" sizes="(min-width: 768px) 320px, 100vw" :alt="''" class="nf-ad__image" />@endif
            <span class="nf-ad__body">
                <span class="nf-ad__headline">{{ $campaign->headline }}</span>
                @if ($campaign->text)<span class="nf-ad__text">{{ $campaign->text }}</span>@endif
            </span>
        </a>
    @else
        <div class="nf-ad__server">{!! $placement->serverHtml !!}</div>
    @endif
    <details class="nf-ad__why">
        <summary>{{ __('ads.why') }}</summary>
        @if ($campaign)
            <p>{{ __('ads.why_campaign', ['advertiser' => $campaign->advertiser]) }}@if ($campaign->paid_by && $campaign->paid_by !== $campaign->advertiser) {{ __('ads.paid_by', ['payer' => $campaign->paid_by]) }}@endif {{ $aimed ? __('ads.why_section') : __('ads.why_everyone') }}</p>
        @else
            <p>{{ __('ads.why_server', ['server' => $placement->serverName]) }}</p>
        @endif
        <p><a href="{{ $cookies }}">{{ __('ads.change') }}</a></p>
    </details>
</aside>
