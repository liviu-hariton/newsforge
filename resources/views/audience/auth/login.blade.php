<x-audience.auth :title="$title" :intro="__('audience.login_intro')">
    <form method="POST" action="{{ $pages->url('link', $locale) }}" class="nf-auth__form" novalidate>
        @csrf
        <div class="nf-field">
            <label for="link-email">{{ __('audience.fields.email') }}</label>
            <input id="link-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
        </div>
        <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('audience.send_link') }}</button>
        <p class="nf-auth__note">{{ __('audience.terms_note') }}</p>
    </form>

    @include('audience.partials.social')

    <details class="nf-auth__password" @if (old('form') === 'password') open @endif>
        <summary>{{ __('audience.with_password') }}<x-icon name="chevron-down" :size="18" /></summary>
        <form method="POST" action="{{ $pages->url('login', $locale) }}" class="nf-auth__form" novalidate>
            @csrf
            <input type="hidden" name="form" value="password">
            <div class="nf-field">
                <label for="login-email">{{ __('audience.fields.email') }}</label>
                <input id="login-email" name="email" type="email" autocomplete="username" required maxlength="190" value="{{ old('email') }}">
            </div>
            <div class="nf-field">
                <label for="login-password">{{ __('audience.fields.password') }}</label>
                <input id="login-password" name="password" type="password" autocomplete="current-password" required maxlength="200">
            </div>
            <label class="nf-check"><input type="checkbox" name="remember" value="1"> {{ __('audience.remember') }}</label>
            <button type="submit" class="nf-button nf-button--outline nf-button--block">{{ __('audience.sign_in') }}</button>
            <p class="nf-auth__links"><a href="{{ $pages->url('forgot', $locale) }}">{{ __('audience.forgot_link') }}</a></p>
        </form>
    </details>

    <p class="nf-auth__links">{{ __('audience.no_account') }} <a href="{{ $pages->url('register', $locale) }}">{{ __('audience.register_link') }}</a></p>
</x-audience.auth>
