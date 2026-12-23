@php
    $heading = $plan->exists ? $plan->nameIn(app()->getLocale()) : __('listings.plans.new.'.$type);
    $major = static fn (?int $minor): ?string => $minor === null ? null : number_format($minor / 100, 2, '.', '');
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('listings.admin.title') => route('admin.listings.index'), __('listings.admin.plans') => route('admin.listings.plans.index'), $heading]" /></x-slot:breadcrumbs>
    @if ($plan->exists)
        <x-slot:actions><x-delete-button :action="route('admin.listings.plans.destroy', $plan)" :name="$heading" :question="__('listings.plans.delete_confirm')" :confirm="__('listings.plans.delete')" /></x-slot:actions>
    @endif
    <x-flash />
    <form method="POST" action="{{ $plan->exists ? route('admin.listings.plans.update', $plan) : route('admin.listings.plans.store') }}" novalidate>
        @csrf @if ($plan->exists) @method('PUT') @endif
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="row row-cards">
            <div class="col-12 col-xl-7">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.translated name="name" :label="__('listings.plans.fields.name')" :values="$plan->getTranslations('name')" maxlength="80" required />
                        <x-form.translated name="description" :label="__('listings.plans.fields.description')" :values="$plan->getTranslations('description')" maxlength="300" :help="__('listings.plans.description_help')" />
                    </div>
                </section>
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.plans.gives') }}</h2></div>
                    <div class="card-body">
                        <div class="row">
                            @if ($type === 'event')
                                <div class="col-12"><p class="text-secondary">{{ __('listings.plans.event_days') }}</p></div>
                            @else
                                <div class="col-md-6"><x-form.field name="days" type="number" min="1" max="365" :label="__('listings.plans.fields.days')" :value="$plan->days" :suffix="__('listings.settings.days')" required /></div>
                            @endif
                            @if ($type !== 'job')
                                <div class="col-md-6"><x-form.field name="photos" type="number" min="1" max="20" :label="__('listings.plans.fields.photos')" :value="$plan->photos" required /></div>
                            @endif
                            <div class="col-md-6"><x-form.field name="featured_days" type="number" min="0" max="90" :label="__('listings.plans.fields.featured_days')" :value="$plan->featured_days" :suffix="__('listings.settings.days')" :help="__('listings.admin.featured_days_help')" required /></div>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6"><x-form.field name="price" type="number" step="0.01" min="0" inputmode="decimal" :label="__('listings.plans.fields.price')" :value="$major($plan->price)" :suffix="$currency" :help="__('listings.plans.price_help')" required /></div>
                            <div class="col-6"><x-form.field name="member_price" type="number" step="0.01" min="0" inputmode="decimal" :label="__('listings.plans.fields.member_price')" :value="$major($plan->member_price)" :suffix="$currency" :help="__('listings.plans.member_price_help')" /></div>
                        </div>
                        <x-form.field name="audience" type="select" :label="__('listings.plans.fields.audience')" :help="__('listings.plans.audience_help')">
                            @foreach (\App\Modules\Listings\Models\ListingPlan::AUDIENCES as $audience)<option value="{{ $audience }}" @selected(old('audience', $plan->audience) === $audience)>{{ __('listings.plans.audiences.'.$audience) }}</option>@endforeach
                        </x-form.field>
                        <x-form.field name="max_active" type="number" min="1" max="1000" :label="__('listings.plans.fields.max_active')" :value="$plan->max_active" :help="__('listings.plans.max_active_help')" />
                    </div>
                </section>
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.switch name="is_active" :label="__('listings.plans.is_active')" :checked="old('is_active', $plan->is_active)" />
                        <x-form.switch name="is_featured" :label="__('listings.plans.is_featured')" :checked="old('is_featured', $plan->is_featured)" />
                        <x-form.field name="position" type="number" :label="__('listings.plans.fields.position')" :value="$plan->position ?? 0" min="0" max="999" />
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('listings.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
