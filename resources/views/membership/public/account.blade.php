@php
    use App\Modules\Membership\Data\MembershipStatus;
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
    $date = static fn ($at): string => $at?->timezone($tz)->locale($locale)->translatedFormat('j F Y') ?? '';
@endphp
<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    @foreach ($donations as $gift)
        <div class="nf-membership__card nf-membership__card--gift">
            <p class="nf-membership__plan">{{ __('membership.donate.your_monthly', ['amount' => \App\Support\MoneyFormat::format($gift->money(), $locale)]) }}</p>
            <form method="POST" action="{{ $action }}/donation/{{ $gift->id }}/cancel">@csrf<button type="submit" class="nf-link-button">{{ __('membership.donate.stop') }}</button></form>
        </div>
    @endforeach
    @foreach ($groups as $group)
        <p class="nf-membership__card nf-membership__card--group">{{ __('membership.groups.account', ['group' => $group]) }}</p>
    @endforeach
    @if (! $membership)
        @if ($groups === [])
            <p class="nf-account__empty">{{ __('membership.account.none') }}</p>
            <p><a class="nf-button nf-button--primary" href="{{ $join }}">{{ __('membership.account.join') }}</a></p>
        @endif
    @else
        @error('membership')<p class="nf-notice nf-notice--error" role="alert">{{ $message }}</p>@enderror
        @if ($membership->status === MembershipStatus::PastDue || $membership->status === MembershipStatus::Paused)
            <form method="POST" action="{{ $action }}/pay" class="nf-notice nf-notice--warn">
                @csrf
                <span>{{ __('membership.account.past_due', ['date' => $date($membership->current_period_end)]) }}</span>
                <button type="submit" class="nf-link-button">{{ __('membership.account.pay_now') }}</button>
            </form>
        @endif
        <div class="nf-membership">
            <div class="nf-membership__card">
                <div>
                    <p class="nf-membership__plan">{{ $membership->plan->getTranslation('name', $locale) }} · {{ MoneyFormat::format($membership->money(), $locale) }} / {{ $membership->interval->every($membership->interval_count, $locale) }}</p>
                    <p class="nf-membership__meta">
                        @if ($membership->status === MembershipStatus::Cancelled)
                            {{ __('membership.account.ended', ['date' => $date($membership->cancelled_at)]) }}
                        @elseif ($membership->cancel_at_period_end)
                            {{ __('membership.account.ends', ['date' => $date($membership->current_period_end)]) }}
                        @else
                            {{ __('membership.account.next') }}: {{ __('membership.account.next_value', ['date' => $date($membership->current_period_end), 'amount' => MoneyFormat::format($membership->money(), $locale)]) }}
                        @endif
                        @if ($card) · {{ __('membership.account.card_value', ['brand' => ucfirst((string) $card->brand), 'last4' => $card->last4]) }}@endif
                    </p>
                </div>
                <span @class(['nf-state', 'nf-state--'.$membership->status->tone()])>@if ($membership->status->grantsAccess())<x-icon name="check" :size="14" />@endif{{ $membership->status->label() }}</span>
            </div>
            <div class="nf-membership__actions">
                @if ($membership->status === MembershipStatus::Cancelled)
                    <a class="nf-button nf-button--primary" href="{{ $join }}">{{ __('membership.account.join_again') }}</a>
                @elseif ($membership->cancel_at_period_end)
                    <form method="POST" action="{{ $action }}/resume">@csrf<button type="submit" class="nf-button nf-button--outline">{{ __('membership.account.resume') }}</button></form>
                @else
                    {{-- Two clicks, no script: open, then confirm. --}}
                    <details class="nf-confirm">
                        <summary class="nf-button nf-button--outline">{{ __('membership.account.cancel') }}</summary>
                        <form method="POST" action="{{ $action }}/cancel" class="nf-confirm__body">
                            @csrf
                            <p>{{ __('membership.account.cancel_confirm') }}</p>
                            <button type="submit" class="nf-button nf-button--danger">{{ __('membership.account.cancel') }}</button>
                        </form>
                    </details>
                @endif
                @if ($card && $membership->status !== MembershipStatus::Cancelled)
                    <form method="POST" action="{{ $action }}/card">@csrf<button type="submit" class="nf-link-button">{{ __('membership.account.forget_card') }}</button></form>
                @elseif (! $card && $membership->status->grantsAccess())
                    <p class="nf-field__help">{{ __('membership.account.no_card') }}</p>
                @endif
            </div>
        </div>

        @if ($invoices->isNotEmpty())
            <table class="nf-table nf-table--spaced">
                <caption>{{ __('membership.account.invoices') }}</caption>
                <thead><tr><th scope="col">{{ __('membership.account.date') }}</th><th scope="col">{{ __('membership.account.invoice_number') }}</th><th scope="col" class="nf-table__num">{{ __('membership.account.amount') }}</th><th scope="col"><span class="visually-hidden">{{ __('membership.account.download') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr><td>{{ $date($invoice->issued_on?->toImmutable()) }}</td><td class="nf-mono">{{ $invoice->label() }}</td><td class="nf-table__num">{{ MoneyFormat::format($invoice->money(), $locale) }}</td><td class="nf-table__num"><a href="{{ $action }}/invoice/{{ $invoice->id }}">PDF</a></td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <table class="nf-table">
            <caption>{{ __('membership.account.payments') }}</caption>
            <thead><tr><th scope="col">{{ __('membership.account.date') }}</th><th scope="col" class="nf-table__num">{{ __('membership.account.amount') }}</th></tr></thead>
            <tbody>
                @forelse ($paid as $payment)
                    <tr><td>{{ $date($payment->paidAt) }}</td><td class="nf-table__num">{{ MoneyFormat::format($payment->amount, $locale) }}</td></tr>
                @empty
                    <tr><td colspan="2">{{ __('membership.account.no_payments') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</x-audience.account>
