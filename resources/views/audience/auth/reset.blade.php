<x-audience.auth :title="$title">
    <form method="POST" action="{{ $pages->url('reset', $locale) }}" class="nf-auth__form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="nf-field">
            <label for="reset-email">{{ __('audience.fields.email') }}</label>
            <input id="reset-email" name="email" type="email" autocomplete="username" required maxlength="190" value="{{ old('email', $email) }}" @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="nf-field">
            <label for="reset-password">{{ __('audience.fields.new_password') }}</label>
            <input id="reset-password" name="password" type="password" autocomplete="new-password" required minlength="10" maxlength="200" aria-describedby="reset-password-help" @error('password') aria-invalid="true" @enderror>
            <p class="nf-field__help" id="reset-password-help">{{ __('audience.password_help') }}</p>
        </div>
        <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('audience.save_password') }}</button>
    </form>
</x-audience.auth>
