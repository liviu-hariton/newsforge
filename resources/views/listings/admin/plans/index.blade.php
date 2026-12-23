@php
    use App\Modules\Listings\Models\Listing;
    use App\Support\MoneyFormat;
@endphp
<x-layouts.admin :title="__('listings.admin.plans')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('listings.admin.title') => route('admin.listings.index'), __('listings.admin.plans')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('listings.plans.intro') }}</x-slot:subtitle>
    <x-flash />
    @if ($unpayable)
        <div class="alert alert-warning" role="status">{{ __('listings.plans.no_processor') }}</div>
    @endif
    @foreach (Listing::TYPES as $type)
        @php($rows = $plans->get($type, collect()))
        <section class="card mb-3" aria-labelledby="plans-{{ $type }}">
            <div class="card-header">
                <div>
                    <h2 class="card-title" id="plans-{{ $type }}">{{ __('listings.public.titles.'.$type) }}</h2>
                    <p class="card-subtitle mb-0">{{ __('listings.settings.posting') }}: {{ mb_strtolower(__('listings.settings.who.'.$settings->posting($type))) }}</p>
                </div>
                <div class="card-actions"><a href="{{ route('admin.listings.plans.create', ['type' => $type]) }}" class="btn btn-sm"><x-icon name="plus" class="me-1" />{{ __('listings.plans.add') }}<span class="visually-hidden">: {{ __('listings.public.titles.'.$type) }}</span></a></div>
            </div>
            @if ($rows->isEmpty())
                <div class="card-body text-secondary">{{ __('listings.plans.none') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <thead><tr><th>{{ __('listings.plans.fields.name') }}</th><th>{{ __('listings.plans.fields.price') }}</th><th>{{ __('listings.plans.gives') }}</th><th>{{ __('listings.plans.fields.audience') }}</th><th class="text-end">{{ __('listings.plans.in_use') }}</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $plan)
                                <tr>
                                    <td><a href="{{ route('admin.listings.plans.edit', $plan) }}" class="fw-medium">{{ $plan->nameIn(app()->getLocale()) }}</a>@if ($plan->is_featured) <span class="badge bg-primary-lt ms-1">{{ __('listings.plans.suggested') }}</span>@endif @unless ($plan->is_active) <span class="badge bg-secondary-lt ms-1">{{ __('listings.plans.inactive') }}</span>@endunless</td>
                                    <td class="nf-num">{{ MoneyFormat::format($plan->priceFor(false)) }}@if ($plan->member_price !== null && $plan->member_price < $plan->price)<div class="small text-secondary">{{ __('listings.plans.members') }}: {{ MoneyFormat::format($plan->priceFor(true)) }}</div>@endif</td>
                                    <td class="text-secondary">{{ $plan->days === null ? __('listings.plan.until_event') : trans_choice('listings.plan.days', $plan->days, ['count' => $plan->days]) }}@if ($type === 'classified'), {{ mb_strtolower(trans_choice('listings.plan.photos', $plan->photos, ['count' => $plan->photos])) }}@endif @if ($plan->featured_days > 0)<div class="small">{{ trans_choice('listings.plan.featured', $plan->featured_days, ['count' => $plan->featured_days]) }}</div>@endif</td>
                                    <td class="text-secondary">{{ __('listings.plans.audiences.'.$plan->audience) }}@if ($plan->max_active)<div class="small">{{ trans_choice('listings.plan.max_active', $plan->max_active, ['count' => $plan->max_active]) }}</div>@endif</td>
                                    <td class="text-end nf-num">{{ $counts[$plan->id] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
</x-layouts.admin>
