<x-layouts.public :title="__('consent.page.title')" robots="noindex, follow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ __('consent.page.title') }}</h1>
        <p class="nf-auth__intro">{{ __('consent.page.intro') }}</p>
        @if (session('consent_saved'))<p class="nf-notice nf-notice--ok" role="status">{{ __('consent.saved') }}</p>@endif
        <form method="POST" action="{{ route('consent.store') }}" class="nf-auth__form">
            @csrf
            <input type="hidden" name="return" value="{{ request()->getRequestUri() }}">
            <fieldset class="nf-consent__purposes nf-consent__purposes--page">
                <legend class="visually-hidden">{{ __('consent.categories') }}</legend>
                <div class="nf-consent__purpose">
                    <label class="nf-check"><input type="checkbox" checked disabled> <span><strong>{{ __('consent.necessary') }}</strong> <span class="nf-consent__muted">({{ __('consent.always_on') }})</span></span></label>
                    <p class="nf-field__help">{{ __('consent.necessary_help') }}</p>
                </div>
                @foreach ($purposes as $purpose)
                    <div class="nf-consent__purpose">
                        <label class="nf-check"><input type="checkbox" name="purposes[]" value="{{ $purpose->key }}" @checked(in_array($purpose->key, $granted, true)) aria-describedby="purpose-{{ $purpose->key }}"> <span><strong>{{ __($purpose->label) }}</strong></span></label>
                        <p class="nf-field__help" id="purpose-{{ $purpose->key }}">{{ __($purpose->help) }}</p>
                    </div>
                @endforeach
            </fieldset>
            <div class="nf-consent__choices">
                <button type="submit" name="choice" value="reject" class="nf-button nf-button--outline">{{ __('consent.reject_all') }}</button>
                <button type="submit" name="choice" value="accept" class="nf-button nf-button--outline">{{ __('consent.accept_all') }}</button>
            </div>
            <button type="submit" name="choice" value="save" class="nf-button nf-button--dark nf-button--block">{{ __('consent.save') }}</button>
            <p class="nf-field__help">{{ $decided ? __('consent.page.change') : __('consent.page.none_yet') }}</p>
        </form>
    </div>
</x-layouts.public>
