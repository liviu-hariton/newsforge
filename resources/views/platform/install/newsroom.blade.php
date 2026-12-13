<x-layouts.auth :title="__('platform.install.newsroom_title')" wide>
    <x-slot:before>@include('platform.install.steps')</x-slot:before>
    <x-flash />
    <p class="text-secondary">{{ __('platform.install.newsroom_text') }}</p>
    <form method="POST" action="{{ route('install.newsroom.save') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <x-form.field name="name" :label="__('platform.install.newsroom.name')" :value="$settings->name === 'Newsforge' ? null : $settings->name" :help="__('platform.install.newsroom.name_help')" required maxlength="120" autofocus />
        <x-form.field name="legal_name" :label="__('platform.install.newsroom.legal_name')" :value="$settings->legal_name" :help="__('platform.install.newsroom.legal_name_help')" maxlength="200" autocomplete="organization" />
        <x-form.field name="logo" type="file" :label="__('platform.install.newsroom.logo')" :help="__('platform.install.newsroom.logo_help')" accept="image/png,image/jpeg,image/webp" />
        <div class="row">
            <div class="col-sm-5">
                <x-form.field name="default_locale" type="select" :label="__('platform.install.newsroom.default_locale')" required>
                    @foreach ($locales as $locale)
                        <option value="{{ $locale }}" lang="{{ $locale }}" @selected(old('default_locale', $defaultLocale) === $locale)>{{ __('platform.languages.'.$locale) }}</option>
                    @endforeach
                </x-form.field>
            </div>
            <div class="col-sm-7">
                <x-form.field name="timezone" type="select" :label="__('platform.install.newsroom.timezone')" required>
                    @foreach (collect($timezones)->groupBy(static fn (string $zone): string => str_contains($zone, '/') ? strstr($zone, '/', true) : 'UTC') as $region => $zones)
                        <optgroup label="{{ $region }}">
                            @foreach ($zones as $zone)
                                <option value="{{ $zone }}" @selected(old('timezone', $timezone) === $zone)>{{ str_replace('_', ' ', $zone) }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-form.field>
            </div>
        </div>
        <p class="form-text mt-n2 mb-3">{{ __('platform.install.newsroom.default_locale_help') }} {{ __('platform.install.newsroom.timezone_help') }}</p>
        <button type="submit" class="btn btn-primary w-100">{{ __('platform.install.continue') }}</button>
    </form>
    @include('platform.install.back')
</x-layouts.auth>
