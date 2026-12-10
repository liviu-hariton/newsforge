@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
    $date = static fn ($at): string => $at?->timezone($tz)->locale($locale)->translatedFormat('j F Y') ?? '';
    $amount = MoneyFormat::format($donation->money(), $locale);
    $active = $donation->status === 'active';
@endphp
{{-- A monthly gift's own page, from the link in its e-mails (no account needed): what it is, and stopping it. --}}
<x-layouts.public :title="__('membership.donate.manage_title')" robots="noindex, nofollow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ __('membership.donate.manage_title') }}</h1>
        @if (session('donation_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('donation_status') }}</p>@endif
        <div class="nf-membership__card nf-membership__card--gift">
            <div>
                <p class="nf-membership__plan">{{ __('membership.donate.per_month', ['amount' => $amount]) }}</p>
                <p class="nf-membership__meta">
                    {{ $donation->number }} ·
                    @if ($active && $donation->next_charge_at)
                        {{ __('membership.donate.next_charge', ['date' => $date($donation->next_charge_at)]) }}
                    @elseif ($active)
                        {{ __('membership.donate.statuses.active') }}
                    @elseif ($donation->status === 'cancelled')
                        {{ __('membership.donate.stopped_on', ['date' => $date($donation->cancelled_at)]) }}
                    @else
                        {{ __('membership.donate.statuses.'.$donation->status) }}
                    @endif
                </p>
            </div>
            @if ($active)
                <form method="POST" action="{{ $stop }}">@csrf<button type="submit" class="nf-button nf-button--outline">{{ __('membership.donate.stop_monthly') }}</button></form>
            @endif
        </div>
        {{-- Just stopped: the confirmation above already says it. --}}
        @unless (! $active && session('donation_status'))
            <p class="nf-auth__intro">{{ $active ? __('membership.donate.manage_text') : __('membership.donate.manage_again') }}</p>
        @endunless
        @unless ($active)<p><a class="nf-button nf-button--primary" href="{{ $donate }}">{{ __('membership.donate.give_again') }}</a></p>@endunless
    </div>
</x-layouts.public>
