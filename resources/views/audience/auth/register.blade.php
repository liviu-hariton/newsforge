<x-audience.auth :title="$title" :intro="__('audience.register_intro')">
    <form method="POST" action="{{ $pages->url('register', $locale) }}" class="nf-auth__form" novalidate>
        @csrf
        <div class="nf-field">
            <label for="register-name">{{ __('audience.fields.name') }}</label>
            <input id="register-name" name="name" type="text" autocomplete="name" required maxlength="120" value="{{ old('name') }}" @error('name') aria-invalid="true" @enderror>
        </div>
        <div class="nf-field">
            <label for="register-email">{{ __('audience.fields.email') }}</label>
            <input id="register-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email') }}" @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="nf-field">
            <label for="register-password">{{ __('audience.fields.password') }}</label>
            <input id="register-password" name="password" type="password" autocomplete="new-password" required minlength="10" maxlength="200" aria-describedby="register-password-help" @error('password') aria-invalid="true" @enderror>
            <p class="nf-field__help" id="register-password-help">{{ __('audience.password_help') }}</p>
        </div>
        <label class="nf-check">
            <input type="checkbox" name="terms" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" @enderror>
            <span>{!! __('audience.terms', [
                'terms' => isset($trust['terms']) ? '<a href="'.e($trust['terms']['url']).'">'.e(__('audience.terms_link')).'</a>' : e(__('audience.terms_link')),
                'privacy' => isset($trust['privacy']) ? '<a href="'.e($trust['privacy']['url']).'">'.e(__('audience.privacy_link')).'</a>' : e(__('audience.privacy_link')),
            ]) !!}</span>
        </label>
        <div class="nf-tips__trap" aria-hidden="true">
            <label for="register-website">Website</label>
            <input id="register-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>
        <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('audience.register') }}</button>
    </form>

    @include('audience.partials.social')

    <p class="nf-auth__links">{{ __('audience.have_account') }} <a href="{{ $pages->url('login', $locale) }}">{{ __('audience.sign_in') }}</a></p>
</x-audience.auth>
