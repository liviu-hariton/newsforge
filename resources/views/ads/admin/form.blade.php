@php
    $tz = config('app.timezone');
    $editing = $campaign->exists;
    $chosenSlots = old('slots', $campaign->slots ?? []);
    $chosenCategories = array_map('intval', old('category_ids', $campaign->category_ids ?? []));
@endphp
<x-layouts.admin :title="$editing ? $campaign->name : __('ads.admin.new')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('ads.admin.title') => route('admin.ads.index'), $editing ? $campaign->name : __('ads.admin.new')]" /></x-slot:breadcrumbs>
    @vite(['resources/js/admin/editor.js'])
    <x-flash />
    <form method="POST" action="{{ $editing ? route('admin.ads.update', $campaign) : route('admin.ads.store') }}" novalidate x-data x-init="$store.nfPicker.url = @js(route('admin.media.picker'))">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-xl-7">
                <section class="card">
                    <div class="card-body">
                        <x-form.field name="name" :label="__('ads.admin.name')" :value="$campaign->name" :help="__('ads.admin.name_help')" maxlength="160" required />
                        <x-form.field name="kind" type="select" :label="__('ads.admin.kind')" :help="__('ads.admin.kind_help')">
                            @foreach (['direct', 'house'] as $kind)<option value="{{ $kind }}" @selected(old('kind', $campaign->kind) === $kind)>{{ __('ads.admin.kinds.'.$kind) }}</option>@endforeach
                        </x-form.field>
                        <div class="row">
                            <div class="col-md-6"><x-form.field name="advertiser" :label="__('ads.admin.advertiser')" :value="$campaign->advertiser" :help="__('ads.admin.advertiser_help')" maxlength="160" required /></div>
                            <div class="col-md-6"><x-form.field name="paid_by" :label="__('ads.admin.paid_by')" :value="$campaign->paid_by" :help="__('ads.admin.paid_by_help')" maxlength="160" /></div>
                        </div>
                        <x-form.field name="headline" :label="__('ads.admin.headline')" :value="$campaign->headline" maxlength="120" required />
                        <x-form.field name="text" type="textarea" rows="2" :label="__('ads.admin.text')" :value="$campaign->text" maxlength="240" />
                        <x-form.field name="link_url" type="url" :label="__('ads.admin.link')" :value="$campaign->link_url" placeholder="https://" maxlength="500" required />
                        <div class="mb-3" x-data="nfImageField({ id: @js($campaign->media_id), thumb: @js($campaign->media_id ? route('admin.media.preview', [$campaign->media_id, 'thumb']) : null) })">
                            <span class="form-label d-block">{{ __('ads.admin.image') }}</span>
                            <input type="hidden" name="media_id" :value="id ?? ''">
                            <template x-if="thumb"><img :src="thumb" alt="" class="nf-panel__thumb" width="160" height="107"></template>
                            <div class="d-flex gap-2 mt-2">
                                <button type="button" class="btn btn-sm" x-on:click="pick()">{{ __('media.pick') }}</button>
                                <button type="button" class="btn btn-sm btn-ghost-danger" x-show="id" x-on:click="clear()">{{ __('media.remove') }}</button>
                            </div>
                            <p class="form-hint">{{ __('ads.admin.image_help') }}</p>
                        </div>
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-5">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.switch name="is_active" :label="__('ads.admin.active')" :checked="$campaign->is_active" />
                        <fieldset class="mb-3">
                            <legend class="form-label">{{ __('ads.admin.slots') }}</legend>
                            @foreach ($slots as $slot)
                                <label class="form-check"><input class="form-check-input" type="checkbox" name="slots[]" value="{{ $slot->value }}" @checked(in_array($slot->value, $chosenSlots, true))><span class="form-check-label">{{ __('ads.slots.'.$slot->value) }}</span></label>
                            @endforeach
                            @error('slots')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </fieldset>
                        <fieldset class="mb-3">
                            <legend class="form-label">{{ __('ads.admin.sections') }}</legend>
                            <p class="form-hint mt-0">{{ __('ads.admin.sections_help') }}</p>
                            <div class="nf-scroll-list">
                                @foreach ($categories as $row)
                                    <label class="form-check" style="margin-left: {{ $row['depth'] }}rem"><input class="form-check-input" type="checkbox" name="category_ids[]" value="{{ $row['term']->id }}" @checked(in_array($row['term']->id, $chosenCategories, true))><span class="form-check-label">{{ $row['term']->name }}</span></label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="row">
                            <div class="col-6"><x-form.field name="starts_at" type="datetime-local" :label="__('ads.admin.starts_at')" :value="$campaign->starts_at?->timezone($tz)->format('Y-m-d\TH:i')" /></div>
                            <div class="col-6"><x-form.field name="ends_at" type="datetime-local" :label="__('ads.admin.ends_at')" :value="$campaign->ends_at?->timezone($tz)->format('Y-m-d\TH:i')" /></div>
                        </div>
                        <x-form.field name="weight" type="number" min="1" max="100" :label="__('ads.admin.weight')" :value="$campaign->weight" :help="__('ads.admin.weight_help')" />
                        @if ($editing)<p class="text-secondary small mb-0">{{ __('ads.admin.counts', ['impressions' => \Illuminate\Support\Number::format($campaign->impressions), 'clicks' => \Illuminate\Support\Number::format($campaign->clicks)]) }}</p>@endif
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('ads.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
