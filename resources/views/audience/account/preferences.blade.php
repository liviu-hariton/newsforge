<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    <div class="nf-account__sections">
        <section aria-labelledby="pref-profile">
            <h2 id="pref-profile">{{ __('audience.preferences.profile') }}</h2>
            <form method="POST" action="{{ $pages->url('preferences', $locale, 'profile') }}" novalidate>
                @csrf @method('PUT')
                <div class="nf-field">
                    <label for="pref-name">{{ __('audience.fields.name') }}</label>
                    <input id="pref-name" name="name" type="text" autocomplete="name" required maxlength="120" value="{{ old('name', $reader->name) }}">
                </div>
                @if (count($languages) > 1)
                    <div class="nf-field">
                        <label for="pref-language">{{ __('audience.fields.language') }}</label>
                        <select id="pref-language" name="language">
                            @foreach ($languages as $language)<option value="{{ $language }}" @selected($reader->locale === $language) lang="{{ $language }}">{{ __('audience.languages.'.$language) }}</option>@endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="language" value="{{ $languages[0] ?? $reader->locale }}">
                @endif
                <button type="submit" class="nf-button nf-button--outline">{{ __('audience.preferences.save') }}</button>
            </form>
        </section>

        <section aria-labelledby="display">
            <h2 id="display">{{ __('audience.preferences.display') }}</h2>
            <form method="POST" action="{{ $pages->url('preferences', $locale) }}">
                @csrf @method('PUT')
                <fieldset class="nf-field">
                    <legend>{{ __('audience.preferences.theme') }}</legend>
                    <div class="nf-segmented">
                        @foreach (__('audience.preferences.themes') as $value => $label)
                            <label><input type="radio" name="theme" value="{{ $value }}" @checked($reader->theme === $value)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <label class="nf-switch"><span>{{ __('audience.preferences.large_text') }}</span><input type="checkbox" role="switch" name="large_text" value="1" @checked($reader->largeText)></label>
                <label class="nf-switch"><span>{{ __('audience.preferences.history') }}<small>{{ __('audience.preferences.history_help') }}</small></span><input type="checkbox" role="switch" name="history" value="1" @checked($reader->historyEnabled)></label>
                <button type="submit" class="nf-button nf-button--outline">{{ __('audience.preferences.save') }}</button>
            </form>
        </section>

        <section aria-labelledby="pref-email">
            <h2 id="pref-email">{{ __('audience.preferences.email') }}</h2>
            <form method="POST" action="{{ $pages->url('preferences', $locale, 'email') }}" novalidate>
                @csrf @method('PUT')
                <div class="nf-field">
                    <label for="pref-email-input">{{ __('audience.fields.email') }}</label>
                    <input id="pref-email-input" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email', $reader->email) }}" aria-describedby="pref-email-help">
                    <p class="nf-field__help" id="pref-email-help">{{ __('audience.preferences.email_help') }}</p>
                </div>
                @if ($reader->hasPassword)
                    <div class="nf-field">
                        <label for="pref-email-password">{{ __('audience.fields.current_password') }}</label>
                        <input id="pref-email-password" name="current_password" type="password" autocomplete="current-password" maxlength="200">
                    </div>
                @endif
                <button type="submit" class="nf-button nf-button--outline">{{ __('audience.preferences.change_email') }}</button>
            </form>
        </section>

        <section aria-labelledby="pref-password">
            <h2 id="pref-password">{{ __('audience.preferences.password') }}</h2>
            @unless ($reader->hasPassword)<p class="nf-field__help">{{ __('audience.preferences.no_password') }}</p>@endunless
            <form method="POST" action="{{ $pages->url('preferences', $locale, 'password') }}" novalidate>
                @csrf @method('PUT')
                <input type="text" name="username" value="{{ $reader->email }}" autocomplete="username" hidden>
                @if ($reader->hasPassword)
                    <div class="nf-field">
                        <label for="pref-current">{{ __('audience.fields.current_password') }}</label>
                        <input id="pref-current" name="current_password" type="password" autocomplete="current-password" required maxlength="200">
                    </div>
                @endif
                <div class="nf-field">
                    <label for="pref-new">{{ __('audience.fields.new_password') }}</label>
                    <input id="pref-new" name="password" type="password" autocomplete="new-password" required minlength="10" maxlength="200" aria-describedby="pref-new-help">
                    <p class="nf-field__help" id="pref-new-help">{{ __('audience.password_help') }}</p>
                </div>
                <div class="nf-field">
                    <label for="pref-confirm">{{ __('audience.fields.password_confirmation') }}</label>
                    <input id="pref-confirm" name="password_confirmation" type="password" autocomplete="new-password" required maxlength="200">
                </div>
                <button type="submit" class="nf-button nf-button--outline">{{ $reader->hasPassword ? __('audience.preferences.change_password') : __('audience.preferences.set_password') }}</button>
            </form>
        </section>

        @if ($providers !== [])
            <section aria-labelledby="pref-connected">
                <h2 id="pref-connected">{{ __('audience.preferences.connected') }}</h2>
                <ul class="nf-account__connected">
                    @foreach ($providers as $provider)
                        <li>
                            <span><x-icon :name="'brand-'.$provider->key" :size="20" />{{ $provider->name }}</span>
                            @if (in_array($provider->key, $connected, true))
                                <form method="POST" action="{{ $pages->url('social', $locale) }}">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="provider" value="{{ $provider->key }}">
                                    <button type="submit" class="nf-link-button" aria-label="{{ __('audience.preferences.disconnect_label', ['provider' => $provider->name]) }}">{{ __('audience.preferences.disconnect') }}</button>
                                </form>
                            @else
                                <a href="{{ $pages->url('social', $locale, $provider->key) }}">{{ __('audience.preferences.connect', ['provider' => $provider->name]) }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-audience.account>
