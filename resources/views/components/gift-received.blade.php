@php($join = app(\App\Modules\Membership\Contracts\Memberships::class)->joinUrl(app()->getLocale()))
{{-- Over the end of a story opened through a member's gift link: who made it possible, and the way to join. --}}
<aside class="nf-gift nf-gift--received" aria-label="{{ __('membership.gift.received_label') }}">
    <p>{{ __('membership.gift.received') }} <a href="{{ $join }}">{{ __('membership.gift.received_join') }}</a></p>
</aside>
