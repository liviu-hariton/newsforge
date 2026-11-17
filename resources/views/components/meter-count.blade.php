@props(['decision'])
{{-- Under a metered story read in full, once few free ones are left (mockups/PublicPaywall › metered counter): segments and words, never a bar alone. --}}
@if ($decision->full && $decision->limit !== null && $decision->used !== null && $decision->remaining() <= 2)
    <aside class="nf-meter" aria-label="{{ __('membership.paywall.meter_label') }}">
        <p role="status">{!! __('membership.paywall.read', ['used' => '<strong>'.$decision->used.'</strong>', 'limit' => $decision->limit, 'month' => e(\App\View\Components\Paywall::monthOf(app()->getLocale()))]) !!}</p>
        <div class="nf-meter__segments" aria-hidden="true">@for ($i = 1; $i <= $decision->limit; $i++)<span @class(['is-used' => $i <= $decision->used])></span>@endfor</div>
        <p class="nf-meter__links"><a href="{{ app(\App\Modules\Membership\Contracts\Memberships::class)->joinUrl(app()->getLocale()) }}">{{ __('membership.join.join') }}</a></p>
    </aside>
@endif
