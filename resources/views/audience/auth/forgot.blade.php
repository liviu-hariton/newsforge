<x-audience.auth :title="$title" :intro="__('audience.forgot_intro')">
    <form method="POST" action="{{ $pages->url('forgot', $locale) }}" class="nf-auth__form" novalidate>
        @csrf
        <div class="nf-field">
            <label for="forgot-email">{{ __('audience.fields.email') }}</label>
            <input id="forgot-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
        </div>
        <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('audience.send_reset') }}</button>
    </form>
    <p class="nf-auth__links"><a href="{{ $pages->url('login', $locale) }}">{{ __('audience.back_to_login') }}</a></p>
</x-audience.auth>
