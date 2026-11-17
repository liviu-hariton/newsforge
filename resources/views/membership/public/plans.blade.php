@php
    use App\Support\MoneyFormat;
    $wanted = (int) request()->integer('plan');
    $chosen = (int) old('plan', $plans->contains('id', $wanted) ? $wanted : ($plans->firstWhere('is_featured', true)?->id ?? $plans->first()?->id));
@endphp
<x-layouts.public :title="__('membership.join.title')" :description="__('membership.join.intro')" :canonical="$action">
    <div class="nf-container nf-join">
        <h1 class="nf-listing__title">{{ __('membership.join.title') }}</h1>
        <p class="nf-join__intro">{{ __('membership.join.intro') }}</p>

        @if ($errors->any())
            <div class="nf-notice nf-notice--error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if ($member)
            <p class="nf-notice nf-notice--ok" role="status">{{ __('membership.join.already') }} <a href="{{ $account }}">{{ __('membership.join.see_account') }}</a></p>
        @elseif ($plans->isEmpty())
            <p class="nf-account__empty">{{ __('membership.join.none') }}</p>
        @elseif (! $available)
            <p class="nf-account__empty">{{ __('membership.join.unavailable') }}</p>
        @else
            <form method="POST" action="{{ $action }}" class="nf-join__form" novalidate>
                @csrf
                <input type="hidden" name="currency" value="{{ $currency }}">
                <fieldset class="nf-plans">
                    <legend class="visually-hidden">{{ __('membership.join.plan') }}</legend>
                    @foreach ($plans as $plan)
                        @php($price = $plan->price($currency))
                        <label class="nf-plan">
                            <span class="nf-plan__head">
                                <input type="radio" name="plan" value="{{ $plan->id }}" @checked($plan->id === $chosen) required>
                                <span class="nf-plan__name">{{ $plan->getTranslation('name', $locale) }}</span>
                            </span>
                            <span class="nf-plan__price">{{ MoneyFormat::format($price, $locale) }}<span> / {{ $plan->interval->every($plan->interval_count, $locale) }}</span></span>
                            @if ($plan->getTranslation('description', $locale, false))<span class="nf-plan__description">{{ $plan->getTranslation('description', $locale, false) }}</span>@endif
                            @if ($plan->benefitLines($locale) !== [])
                                <ul class="nf-benefits">@foreach ($plan->benefitLines($locale) as $line)<li>{{ $line }}</li>@endforeach</ul>
                            @endif
                        </label>
                    @endforeach
                </fieldset>

                @unless ($reader)<p class="nf-auth__note">{{ __('membership.join.sign_in_first') }}</p>@endunless

                @if ($recurring)
                    <label class="nf-check"><input type="checkbox" name="auto_renew" value="1" @checked(old('auto_renew', true))> <span>{{ __('membership.join.auto_renew') }}</span></label>
                @else
                    <p class="nf-auth__note">{{ __('membership.join.manual_renew') }}</p>
                @endif
                <details class="nf-billing" @if (old('billing.company')) open @endif>
                    <summary>{{ __('membership.join.company_invoice') }}</summary>
                    <div class="nf-billing__fields">
                        @foreach (['company' => 'organization', 'tax_id' => 'off', 'registration' => 'off', 'street' => 'street-address', 'locality' => 'address-level2', 'county' => 'address-level1'] as $field => $autocomplete)
                            <div class="nf-field">
                                <label for="billing-{{ $field }}">{{ __('membership.join.billing.'.$field) }}</label>
                                <input id="billing-{{ $field }}" name="billing[{{ $field }}]" type="text" maxlength="200" autocomplete="{{ $autocomplete }}" value="{{ old('billing.'.$field) }}" @error('billing.'.$field) aria-invalid="true" @enderror>
                            </div>
                        @endforeach
                    </div>
                </details>
                <label class="nf-check">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" @enderror>
                    <span>{!! __('membership.join.terms', [
                        'terms' => $terms ? '<a href="'.e($terms).'">'.e(__('membership.join.terms_link')).'</a>' : e(__('membership.join.terms_link')),
                    ]) !!}</span>
                </label>
                <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('membership.join.join') }}</button>
                <p class="nf-join__cancel">{{ __('membership.join.cancel_note') }}</p>
            </form>
        @endif
    </div>
</x-layouts.public>
