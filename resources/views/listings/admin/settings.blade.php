@php
    use App\Modules\Listings\Models\Listing;
    use App\Modules\Listings\Settings\ListingSettings;
@endphp
<x-layouts.admin :title="__('listings.admin.settings')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('listings.admin.title') => route('admin.listings.index'), __('listings.admin.settings')]" /></x-slot:breadcrumbs>
    <x-flash />
    <form method="POST" action="{{ route('admin.listings.settings.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="row row-cards">
            <div class="col-12">
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.settings.sections') }}</h2></div>
                    <div class="table-responsive">
                        <table class="table card-table table-vcenter">
                            <thead><tr><th>{{ __('listings.admin.type') }}</th><th>{{ __('listings.settings.shown') }}</th><th>{{ __('listings.settings.posting') }}</th></tr></thead>
                            <tbody>
                                @foreach (Listing::TYPES as $type)
                                    <tr>
                                        <th scope="row">{{ __('listings.types.'.$type) }}</th>
                                        <td><x-form.checkbox name="types[]" :value="$type" :checked="in_array($type, $settings->types, true)" :label="__('listings.settings.shown_short')" flush /></td>
                                        <td style="min-width: 16rem"><label class="visually-hidden" for="posting-{{ $type }}">{{ __('listings.settings.posting') }}: {{ __('listings.types.'.$type) }}</label><select id="posting-{{ $type }}" name="posting[{{ $type }}]" class="form-select @error('posting.'.$type) is-invalid @enderror">@foreach (ListingSettings::POSTING as $who)<option value="{{ $who }}" @selected(old('posting.'.$type, $settings->posting[$type] ?? 'nobody') === $who)>{{ __('listings.settings.who.'.$who) }}</option>@endforeach</select></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body"><p class="form-text mb-0">{{ __('listings.settings.posting_help') }} <a href="{{ route('admin.listings.plans.index') }}">{{ __('listings.settings.see_plans') }}</a></p></div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="trusted_after" type="number" min="0" max="100" :label="__('listings.settings.trusted_after')" :value="$settings->trusted_after" :help="__('listings.settings.trusted_help')" />
                        <x-form.field name="remind_days" type="number" min="1" max="30" :label="__('listings.settings.remind_days')" :value="$settings->remind_days" :suffix="__('listings.settings.days')" :help="__('listings.settings.remind_help')" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.settings.own') }}</h2></div>
                    <div class="card-body">
                        <p class="text-secondary">{{ __('listings.settings.own_help') }}</p>
                        @foreach (['classified', 'job'] as $type)
                            <x-form.field :name="'durations['.$type.']'" type="number" min="1" max="365" :label="__('listings.settings.own_duration.'.$type)" :value="$settings->duration($type)" :suffix="__('listings.settings.days')" />
                        @endforeach
                        <x-form.field name="max_photos" type="number" min="1" max="20" :label="__('listings.settings.max_photos')" :value="$settings->max_photos" :help="__('listings.settings.max_photos_help')" />
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('listings.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
