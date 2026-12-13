<x-layouts.admin :title="__('platform.editions.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('platform.editions.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('platform.editions.intro') }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-lg-7">
            <form method="POST" action="{{ route('admin.settings.languages.update') }}" class="card" novalidate>
                @csrf @method('PUT')
                <div class="card-body">
                    <fieldset>
                        <legend class="visually-hidden">{{ __('platform.editions.title') }}</legend>
                        @foreach ($locales as $locale)
                            @if ($locale === $defaultLocale)
                                <label class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" checked disabled>
                                    <span class="form-check-label" lang="{{ $locale }}">{{ __('platform.languages.'.$locale) }}</span>
                                    <span class="form-check-description">{{ __('platform.editions.main') }}</span>
                                </label>
                            @else
                                <x-form.checkbox name="locales[]" :value="$locale" :checked="in_array($locale, $enabled, true)" :label="__('platform.languages.'.$locale)" :help="__('platform.editions.at', ['path' => '/'.$locale])" />
                            @endif
                        @endforeach
                    </fieldset>
                    <p class="form-text mb-0">{{ __('platform.editions.off_note') }}</p>
                </div>
                <div class="card-footer text-end"><button type="submit" class="btn btn-primary">{{ __('platform.editions.save') }}</button></div>
            </form>
        </div>
    </div>
</x-layouts.admin>
