<x-layouts.admin :title="__('membership.admin.paywall')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.members') => route('admin.membership.members.index'), __('membership.admin.paywall')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('membership.admin.paywall_intro') }}</x-slot:subtitle>
    <x-flash />
    @unless ($accounts)
        <div class="alert alert-warning" role="note">{{ __('membership.admin.accounts_off') }} <a href="{{ route('admin.settings.readers.edit') }}">{{ __('audience.settings.title') }}</a></div>
    @endunless
    <form method="POST" action="{{ route('admin.membership.paywall.update') }}" novalidate>
        @csrf @method('PUT')
        <div class="row row-cards">
            <div class="col-12 col-xl-6">
                <section class="card">
                    <div class="card-body">
                        <x-form.field name="registration_after" type="number" min="0" max="100" :label="__('membership.admin.registration_after')" :value="$settings->registration_after" :help="__('membership.admin.registration_after_help')" />
                        <x-form.field name="meter_limit" type="number" min="0" max="100" :label="__('membership.admin.meter_limit')" :value="$settings->meter_limit" :help="__('membership.admin.meter_limit_help')" />
                        <x-form.field name="teaser_blocks" type="number" min="1" max="10" :label="__('membership.admin.teaser_blocks')" :value="$settings->teaser_blocks" />
                        <x-form.field name="gift_links_per_month" type="number" min="0" max="100" :label="__('membership.admin.gift_links')" :value="$settings->gift_links_per_month" :help="__('membership.admin.gift_links_help')" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-xl-6">
                <section class="card mb-3">
                    <div class="card-body">
                        <x-form.field name="free_category_ids[]" id="f-free_category_ids" type="select" :label="__('membership.admin.free_sections')" :help="__('membership.admin.free_sections_help')" multiple size="8">
                            @foreach ($categories as ['term' => $term, 'depth' => $depth])<option value="{{ $term->id }}" @selected(in_array($term->id, $settings->free_category_ids, true))>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>@endforeach
                        </x-form.field>
                        @if ($groups === [])
                            <p class="text-secondary small mb-0">{{ __('membership.admin.no_reader_groups') }}</p>
                        @else
                            <x-form.field name="access_group_ids[]" id="f-access_group_ids" type="select" :label="__('membership.admin.access_groups')" :help="__('membership.admin.access_groups_help')" multiple size="5">
                                @foreach ($groups as $group)<option value="{{ $group['id'] }}" @selected(in_array($group['id'], $settings->access_group_ids, true))>{{ $group['name'] }}</option>@endforeach
                            </x-form.field>
                        @endif
                    </div>
                </section>
                <div class="nf-sticky-actions"><button type="submit" class="btn btn-primary w-100">{{ __('membership.admin.save') }}</button></div>
            </div>
        </div>
    </form>
</x-layouts.admin>
