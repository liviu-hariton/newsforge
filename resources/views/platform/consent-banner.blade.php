@php $ads = collect($purposes)->contains('key', 'ads'); @endphp
<section class="nf-consent" role="region" aria-labelledby="nf-consent-title">
    <form method="POST" action="{{ route('consent.store') }}" class="nf-consent__form">
        @csrf
        <input type="hidden" name="return" value="{{ $return }}">
        <h2 class="nf-consent__title" id="nf-consent-title">{{ __('consent.banner.title') }}</h2>
        <p class="nf-consent__text">{{ __('consent.banner.text') }} <strong>{{ $ads ? __('consent.banner.no_selling') : __('consent.banner.no_ads') }}</strong></p>
        <fieldset class="nf-consent__purposes">
            <legend class="visually-hidden">{{ __('consent.categories') }}</legend>
            <label class="nf-check"><input type="checkbox" checked disabled> <span>{{ __('consent.necessary') }} <span class="nf-consent__muted">({{ __('consent.always_on') }})</span></span></label>
            @foreach ($purposes as $purpose)
                <label class="nf-check"><input type="checkbox" name="purposes[]" value="{{ $purpose->key }}"> <span>{{ __($purpose->label) }}</span></label>
            @endforeach
        </fieldset>
        <div class="nf-consent__choices">
            <button type="submit" name="choice" value="reject" class="nf-button nf-button--outline">{{ __('consent.reject_all') }}</button>
            <button type="submit" name="choice" value="accept" class="nf-button nf-button--outline">{{ __('consent.accept_all') }}</button>
        </div>
        <button type="submit" name="choice" value="save" class="nf-button nf-button--dark nf-button--block">{{ __('consent.save') }}</button>
        <a href="{{ $settings }}" class="nf-consent__more">{{ __('consent.banner.more') }}</a>
    </form>
</section>
