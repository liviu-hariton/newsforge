@php
    use App\Modules\Listings\Models\Listing;
    $major = static fn (int $minor): string => rtrim(rtrim(number_format($minor / 100, 2, '.', ''), '0'), '.');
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
                            <thead><tr><th>{{ __('listings.admin.type') }}</th><th>{{ __('listings.settings.shown') }}</th><th>{{ __('listings.settings.readers') }}</th><th>{{ __('listings.settings.fee') }}</th><th>{{ __('listings.settings.featured_fee') }}</th><th>{{ __('listings.settings.duration') }}</th></tr></thead>
                            <tbody>
                                @foreach (Listing::TYPES as $type)
                                    <tr>
                                        <th scope="row">{{ __('listings.types.'.$type) }}</th>
                                        <td><x-form.checkbox name="types[]" :value="$type" :checked="in_array($type, $settings->types, true)" :label="__('listings.settings.shown_short')" flush /></td>
                                        <td><x-form.checkbox name="reader_types[]" :value="$type" :checked="in_array($type, $settings->reader_types, true)" :label="__('listings.settings.readers_short')" flush /></td>
                                        <td style="min-width: 9rem"><label class="visually-hidden" for="fee-{{ $type }}">{{ __('listings.settings.fee') }}</label><div class="input-group"><input id="fee-{{ $type }}" name="fees[{{ $type }}]" type="number" min="0" step="0.01" inputmode="decimal" class="form-control @error('fees.'.$type) is-invalid @enderror" value="{{ old('fees.'.$type, $major($settings->fees[$type] ?? 0)) }}"><span class="input-group-text">{{ $currency }}</span></div></td>
                                        <td style="min-width: 9rem"><label class="visually-hidden" for="ffee-{{ $type }}">{{ __('listings.settings.featured_fee') }}</label><div class="input-group"><input id="ffee-{{ $type }}" name="featured_fees[{{ $type }}]" type="number" min="0" step="0.01" inputmode="decimal" class="form-control @error('featured_fees.'.$type) is-invalid @enderror" value="{{ old('featured_fees.'.$type, $major($settings->featured_fees[$type] ?? 0)) }}"><span class="input-group-text">{{ $currency }}</span></div></td>
                                        <td style="min-width: 8rem">
                                            @if ($type === 'event')
                                                <span class="text-secondary small">{{ __('listings.settings.until_event') }}</span>
                                            @else
                                                <label class="visually-hidden" for="dur-{{ $type }}">{{ __('listings.settings.duration') }}</label><div class="input-group"><input id="dur-{{ $type }}" name="durations[{{ $type }}]" type="number" min="1" max="365" class="form-control @error('durations.'.$type) is-invalid @enderror" value="{{ old('durations.'.$type, $settings->durations[$type] ?? 30) }}"><span class="input-group-text">{{ __('listings.settings.days') }}</span></div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body"><p class="form-text mb-0">{{ __('listings.settings.fees_help') }}</p></div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="featured_days" type="number" min="1" max="90" :label="__('listings.settings.featured_days')" :value="$settings->featured_days" :suffix="__('listings.settings.days')" />
                        <x-form.field name="max_photos" type="number" min="1" max="20" :label="__('listings.settings.max_photos')" :value="$settings->max_photos" :help="__('listings.settings.max_photos_help')" />
                        <x-form.field name="remind_days" type="number" min="1" max="30" :label="__('listings.settings.remind_days')" :value="$settings->remind_days" :suffix="__('listings.settings.days')" :help="__('listings.settings.remind_help')" />
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('listings.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
