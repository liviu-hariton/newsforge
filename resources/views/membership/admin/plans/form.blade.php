@php($heading = $plan->exists ? $plan->name : __('membership.admin.new_plan'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.plans') => route('admin.membership.plans.index'), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    @inject('editions', 'App\Modules\Platform\Contracts\Editions')
    <form method="POST" action="{{ $plan->exists ? route('admin.membership.plans.update', $plan) : route('admin.membership.plans.store') }}" novalidate>
        @csrf @if ($plan->exists) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-7">
                <section class="card">
                    <div class="card-body">
                        <x-form.translated name="name" :label="__('membership.admin.name')" :values="$plan->getTranslations('name')" required />
                        <x-form.translated name="description" :label="__('membership.admin.description')" :values="$plan->getTranslations('description')" />
                        @foreach ($editions->enabled() as $locale)
                            <x-form.field :name="'benefits['.$locale.']'" type="textarea" rows="4" :label="__('membership.admin.benefits').(count($editions->enabled()) > 1 ? ' ('.strtoupper($locale).')' : '')" :value="implode(PHP_EOL, $plan->benefitLines($locale))" :help="$loop->last ? __('membership.admin.benefits_help') : null" :lang="$locale" />
                        @endforeach
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-5"><x-form.field name="interval_count" type="number" :label="__('membership.admin.interval_count')" :value="$plan->interval_count" min="1" max="24" required /></div>
                            <div class="col-7">
                                <x-form.field name="interval" type="select" :label="__('membership.admin.interval')">
                                    @foreach (\App\Modules\Membership\Data\PlanInterval::cases() as $interval)<option value="{{ $interval->value }}" @selected(old('interval', $plan->interval?->value) === $interval->value)>{{ $interval->label() }}</option>@endforeach
                                </x-form.field>
                            </div>
                        </div>
                        <fieldset>
                            <legend class="form-label">{{ __('membership.admin.prices') }}</legend>
                            <div class="row">
                                @foreach ($currencies as $currency)
                                    <div class="col-6"><x-form.field :name="'prices['.$currency.']'" type="number" step="0.01" min="0" :label="$currency" :value="isset($plan->prices[$currency]) ? number_format($plan->prices[$currency] / 100, 2, '.', '') : null" /></div>
                                @endforeach
                            </div>
                            <p class="form-hint">{{ __('membership.admin.prices_help') }}</p>
                            @error('prices')<div class="text-danger small">{{ $message }}</div>@enderror
                        </fieldset>
                        <x-form.switch name="ad_free" :label="__('membership.admin.ad_free')" :checked="old('ad_free', $plan->ad_free)" />
                        <x-form.switch name="is_featured" :label="__('membership.admin.is_featured')" :checked="old('is_featured', $plan->is_featured)" />
                        <x-form.switch name="is_active" :label="__('membership.admin.is_active')" :checked="old('is_active', $plan->is_active)" />
                        <x-form.field name="position" type="number" :label="__('membership.admin.position')" :value="$plan->position ?? 0" min="0" max="999" />
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('membership.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
