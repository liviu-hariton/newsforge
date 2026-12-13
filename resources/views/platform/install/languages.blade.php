<x-layouts.auth :title="__('platform.install.languages_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <p class="text-secondary">{{ __('platform.install.languages_text') }}</p>
    <form method="POST" action="{{ route('install.languages.save') }}" novalidate>
        @csrf
        <fieldset class="mb-3">
            <legend class="visually-hidden">{{ __('platform.install.languages_title') }}</legend>
            @foreach ($locales as $locale)
                @if ($locale === $defaultLocale)
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" checked disabled>
                        <span class="form-check-label" lang="{{ $locale }}">{{ __('platform.languages.'.$locale) }}</span>
                        <span class="form-check-description">{{ __('platform.install.main_edition') }}</span>
                    </label>
                @else
                    <x-form.checkbox name="locales[]" :value="$locale" :checked="in_array($locale, $enabled, true)" :label="__('platform.languages.'.$locale)" :help="__('platform.install.edition_at', ['path' => '/'.$locale])" />
                @endif
            @endforeach
        </fieldset>
        <p class="form-text mb-3">{{ __('platform.install.languages_later') }}</p>
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</button>
    </form>
    @include('platform.install.back')
</x-layouts.auth>
