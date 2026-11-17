<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    <p class="nf-account__lead">{{ __('audience.data.intro') }}</p>
    <div class="nf-account__sections">
        <section aria-labelledby="data-export">
            <h2 id="data-export">{{ __('audience.data.export_title') }}</h2>
            <p>{{ __('audience.data.export_text') }}</p>
            <a class="nf-button nf-button--outline" href="{{ $pages->url('data', $locale, 'export') }}" download><x-icon name="download" :size="18" />{{ __('audience.data.export') }}</a>
        </section>
        <section aria-labelledby="data-delete">
            <h2 id="data-delete">{{ __('audience.data.delete_title') }}</h2>
            <p>{{ __('audience.data.delete_text') }}</p>
            <form method="POST" action="{{ $pages->url('data', $locale) }}" novalidate>
                @csrf @method('DELETE')
                @if ($reader->hasPassword)
                    <input type="text" name="username" value="{{ $reader->email }}" autocomplete="username" hidden>
                    <div class="nf-field">
                        <label for="delete-password">{{ __('audience.fields.current_password') }}</label>
                        <input id="delete-password" name="current_password" type="password" autocomplete="current-password" required maxlength="200" @error('current_password') aria-invalid="true" @enderror>
                    </div>
                @endif
                <label class="nf-check"><input type="checkbox" name="confirm" value="1" required @error('confirm') aria-invalid="true" @enderror> {{ __('audience.data.confirm_label') }}</label>
                <button type="submit" class="nf-button nf-button--danger">{{ __('audience.data.delete') }}</button>
            </form>
        </section>
    </div>
</x-audience.account>
