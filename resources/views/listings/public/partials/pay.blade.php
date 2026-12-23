{{-- Who the invoice is for, and the consent a paid plan needs. Shown only while a plan with a price is chosen (CSS), and checked only then. --}}
@if (array_filter($offers, static fn (\App\Modules\Listings\Data\ListingOffer $offer): bool => $offer->isPaid()) !== [])
    <fieldset class="nf-lform__group nf-lform__pay">
        <legend>{{ __('listings.form.pay_title') }}</legend>
        <p class="nf-field__help">{{ __(($renewing ?? false) ? 'listings.renew.pay_now' : 'listings.form.pay_after') }}</p>
        <details class="nf-billing" @if (old('billing.company')) open @endif>
            <summary>{{ __('membership.join.company_invoice') }}</summary>
            <div class="nf-billing__fields">
                @foreach (['company' => 'organization', 'tax_id' => 'off', 'registration' => 'off', 'street' => 'street-address', 'locality' => 'address-level2', 'county' => 'address-level1'] as $field => $autocomplete)
                    <div class="nf-field"><label for="billing-{{ $field }}">{{ __('membership.join.billing.'.$field) }}</label><input id="billing-{{ $field }}" name="billing[{{ $field }}]" type="text" maxlength="200" autocomplete="{{ $autocomplete }}" value="{{ old('billing.'.$field) }}" @error('billing.'.$field) aria-invalid="true" @enderror></div>
                @endforeach
            </div>
        </details>
        <label class="nf-check"><input type="checkbox" name="start_now" value="1" @checked(old('start_now')) @error('start_now') aria-invalid="true" @enderror> <span>{{ __('listings.form.start_now') }}</span></label>
    </fieldset>
@endif
