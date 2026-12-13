<x-layouts.admin :title="__('platform.newsroom.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('platform.newsroom.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('platform.newsroom.intro') }}</x-slot:subtitle>
    <x-flash />
    <form method="POST" action="{{ route('admin.settings.newsroom.update') }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        <div class="row row-cards">
            <div class="col-12 col-lg-7">
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('platform.newsroom.identity') }}</h2></div>
                    <div class="card-body">
                        <x-form.field name="name" :label="__('platform.newsroom.name')" :value="$settings->name" :help="__('platform.newsroom.name_help')" required maxlength="120" />
                        <x-form.translated name="tagline" :label="__('platform.newsroom.tagline')" :values="$settings->tagline" :help="__('platform.newsroom.tagline_help')" maxlength="200" />
                        <x-form.field name="timezone" type="select" :label="__('platform.newsroom.timezone')" :help="__('platform.newsroom.timezone_help')" required>
                            @foreach (collect($timezones)->groupBy(static fn (string $zone): string => str_contains($zone, '/') ? strstr($zone, '/', true) : 'UTC') as $region => $zones)
                                <optgroup label="{{ $region }}">
                                    @foreach ($zones as $zone)
                                        <option value="{{ $zone }}" @selected(old('timezone', $timezone) === $zone)>{{ str_replace('_', ' ', $zone) }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </x-form.field>
                        <x-form.switch name="show_powered_by" :label="__('platform.newsroom.powered_by')" :checked="$settings->show_powered_by" :help="__('platform.newsroom.powered_by_help')" />
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('platform.newsroom.publisher') }}</h2></div>
                    <div class="card-body">
                        <p class="text-secondary">{{ __('platform.newsroom.publisher_intro') }}</p>
                        <x-form.field name="legal_name" :label="__('platform.newsroom.legal_name')" :value="$settings->legal_name" :help="__('platform.newsroom.legal_name_help')" maxlength="200" />
                        <div class="row">
                            <div class="col-md-7"><x-form.field name="email" type="email" :label="__('platform.newsroom.email')" :value="$settings->email" :help="__('platform.newsroom.email_help')" maxlength="200" /></div>
                            <div class="col-md-5"><x-form.field name="phone" type="tel" :label="__('platform.newsroom.phone')" :value="$settings->phone" maxlength="50" /></div>
                        </div>
                        <x-form.field name="address" type="textarea" rows="2" :label="__('platform.newsroom.address')" :value="$settings->address" maxlength="500" />
                        <x-form.field name="founding_year" type="number" :label="__('platform.newsroom.founding_year')" :value="$settings->founding_year" min="1500" :max="now()->year" class="w-auto" inputmode="numeric" />
                        <x-form.field name="profiles" type="textarea" rows="3" :label="__('platform.newsroom.profiles')" :value="implode(PHP_EOL, $settings->profiles)" :help="__('platform.newsroom.profiles_help')" class="font-monospace" />
                    </div>
                </section>

                <section class="card mt-3">
                    <div class="card-header"><h2 class="card-title">{{ __('platform.newsroom.sender') }}</h2></div>
                    <div class="card-body">
                        <p class="text-secondary">{{ __('platform.newsroom.sender_intro') }}</p>
                        <div class="row">
                            <div class="col-md-7"><x-form.field name="mail_from_address" type="email" :label="__('platform.newsroom.mail_from_address')" :value="$settings->mail_from_address" :help="__('platform.newsroom.mail_from_address_help')" :placeholder="config('mail.from.address')" maxlength="200" /></div>
                            <div class="col-md-5"><x-form.field name="mail_from_name" :label="__('platform.newsroom.mail_from_name')" :value="$settings->mail_from_name" :placeholder="config('mail.from.name')" maxlength="120" /></div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-lg-5">
                <section class="card">
                    <div class="card-header"><h2 class="card-title">{{ __('platform.newsroom.logos') }}</h2></div>
                    <div class="card-body">
                        <p class="text-secondary">{{ __('platform.newsroom.logos_intro') }}</p>
                        @foreach (['logo' => $identity->logoUrl, 'logo_dark' => $identity->logoDarkUrl] as $field => $url)
                            <fieldset @class(['mb-4' => $loop->first])>
                                <legend class="form-label">{{ __('platform.newsroom.'.$field) }}</legend>
                                @if ($url)
                                    <div @class(['border rounded p-3 mb-2', 'bg-dark' => $field === 'logo_dark', 'bg-white' => $field === 'logo']) @if ($field === 'logo_dark') data-bs-theme="dark" @endif>
                                        <img src="{{ $url }}" alt="{{ __('platform.newsroom.current', ['name' => $settings->name]) }}" height="40" class="d-block" style="max-width: 100%; height: 40px; width: auto">
                                    </div>
                                    <x-form.checkbox :name="'remove_'.$field" :label="__('platform.newsroom.remove')" />
                                @else
                                    <p class="text-secondary small mb-2">{{ __('platform.newsroom.'.($field === 'logo' ? 'no_logo' : 'no_logo_dark')) }}</p>
                                @endif
                                <x-form.field :name="$field" type="file" :label="__('platform.newsroom.'.($url ? 'replace' : 'upload'))" :help="__('platform.newsroom.logo_help')" accept="image/png,image/jpeg,image/webp" />
                            </fieldset>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
        <div class="mt-3 text-end"><button type="submit" class="btn btn-primary">{{ __('platform.newsroom.save') }}</button></div>
    </form>
</x-layouts.admin>
