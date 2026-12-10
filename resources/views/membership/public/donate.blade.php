@php
    use App\Support\MoneyFormat;
    $suggested = $settings->suggested();
    $chosen = (int) old('amount', $suggested[1] ?? $suggested[0] ?? $settings->minimum);
@endphp
<x-layouts.public :title="__('membership.donate.title')" :description="__('membership.donate.intro')" :canonical="$action">
    <div class="nf-container nf-join">
        <h1 class="nf-listing__title">{{ __('membership.donate.title') }}</h1>
        <p class="nf-join__intro">{{ __('membership.donate.intro') }}</p>

        @if ($errors->any())
            <div class="nf-notice nf-notice--error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if (! $available)
            <p class="nf-account__empty">{{ __('membership.join.unavailable') }}</p>
        @else
            <form method="POST" action="{{ $action }}" class="nf-join__form" novalidate>
                @csrf
                @if ($monthly)
                    <fieldset class="nf-field">
                        <legend>{{ __('membership.donate.frequency') }}</legend>
                        <div class="nf-segmented">
                            @foreach (['once', 'monthly'] as $frequency)
                                <label><input type="radio" name="frequency" value="{{ $frequency }}" @checked(old('frequency', 'once') === $frequency)><span>{{ __('membership.donate.frequencies.'.$frequency) }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <input type="hidden" name="frequency" value="once">
                @endif
                <fieldset class="nf-field">
                    <legend>{{ __('membership.donate.amount') }} ({{ $currency }})</legend>
                    <div class="nf-amounts">
                        @foreach ($suggested as $amount)
                            <label class="nf-amount"><input type="radio" name="amount" value="{{ $amount }}" @checked($chosen === $amount)><span>{{ MoneyFormat::format(\Brick\Money\Money::of($amount, $currency), $locale) }}</span></label>
                        @endforeach
                        <label class="nf-amount nf-amount--other">
                            <span class="visually-hidden">{{ __('membership.donate.other') }}</span>
                            <input type="number" name="amount_other" min="{{ $settings->minimum }}" max="100000" step="1" inputmode="numeric" placeholder="{{ __('membership.donate.other') }}" value="{{ old('amount_other') }}">
                        </label>
                    </div>
                    <p class="nf-field__help">{{ __('membership.donate.minimum', ['amount' => MoneyFormat::format(\Brick\Money\Money::of($settings->minimum, $currency), $locale)]) }}</p>
                </fieldset>
                @unless ($reader)
                    <div class="nf-field"><label for="donate-name">{{ __('audience.fields.name') }}</label><input id="donate-name" name="name" type="text" autocomplete="name" required maxlength="120" value="{{ old('name') }}"></div>
                    <div class="nf-field"><label for="donate-email">{{ __('audience.fields.email') }}</label><input id="donate-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email') }}"></div>
                @endunless
                @if ($supporters)
                    <label class="nf-check"><input type="checkbox" name="is_public" value="1" @checked(old('is_public'))> <span>{{ __('membership.donate.public') }}</span></label>
                @endif
                <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('membership.donate.give') }}</button>
                <p class="nf-join__cancel">{{ __('membership.donate.note') }}@if ($monthly) {{ $accounts ? __('membership.donate.monthly_note') : __('membership.donate.monthly_note_link') }}@endif</p>
            </form>
            @if ($supporters)<p class="nf-auth__links"><a href="{{ $supporters }}">{{ __('membership.donate.see_supporters') }}</a></p>@endif
            @unless ($accounts)
                {{-- No accounts: a monthly donor who lost the e-mail gets a new link to their gift. --}}
                <details class="nf-donate__link" @if (session('donation_status') || $errors->donation_link->any()) open @endif>
                    <summary>{{ __('membership.donate.lost_link') }}<x-icon name="chevron-down" :size="18" /></summary>
                    @if (session('donation_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('donation_status') }}</p>@endif
                    <form method="POST" action="{{ route('membership.donation.link') }}" class="nf-field" novalidate>
                        @csrf
                        <label for="donation-link-email">{{ __('audience.fields.email') }}</label>
                        <div class="nf-donate__link-row">
                            <input id="donation-link-email" name="link_email" type="email" autocomplete="email" required maxlength="190" @error('link_email', 'donation_link') aria-invalid="true" aria-describedby="donation-link-error" @enderror>
                            <button type="submit" class="nf-button nf-button--outline">{{ __('membership.donate.send_link') }}</button>
                        </div>
                        @error('link_email', 'donation_link')<p class="nf-field__error" id="donation-link-error" role="alert">{{ $message }}</p>@enderror
                        <p class="nf-field__help">{{ __('membership.donate.lost_link_help') }}</p>
                    </form>
                </details>
            @endunless
        @endif
    </div>
</x-layouts.public>
