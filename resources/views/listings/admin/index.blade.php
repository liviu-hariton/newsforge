@php
    $tz = config('app.timezone');
    $tone = ['published' => 'success', 'pending' => 'pending', 'awaiting_payment' => 'warning', 'rejected' => 'danger', 'removed' => 'danger', 'expired' => 'neutral', 'withdrawn' => 'neutral'];
    $tabCount = ['pending' => $counts['pending'] ?? 0, 'awaiting_payment' => $counts['awaiting_payment'] ?? 0, 'published' => $counts['published'] ?? 0];
@endphp
<x-layouts.admin :title="__('listings.admin.title')">
    <x-slot:actions>
        @can('listings.moderate')<a href="{{ route('admin.listings.reports') }}" class="btn">{{ __('listings.admin.reports') }}@if ($openReports > 0) <span class="badge bg-danger text-white ms-1">{{ $openReports }}</span>@endif</a>@endcan
        @if ($canManage)
            <a href="{{ route('admin.listings.categories') }}" class="btn">{{ __('listings.admin.categories') }}</a>
            <a href="{{ route('admin.listings.plans.index') }}" class="btn">{{ __('listings.admin.plans') }}</a>
            <a href="{{ route('admin.listings.settings') }}" class="btn">{{ __('listings.admin.settings') }}</a>
            <div class="dropdown">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><x-icon name="plus" class="me-1" />{{ __('listings.admin.new') }}</button>
                <div class="dropdown-menu dropdown-menu-end">
                    @foreach (\App\Modules\Listings\Models\Listing::TYPES as $newType)<a class="dropdown-item" href="{{ route('admin.listings.create', $newType) }}">{{ __('listings.types.'.$newType) }}</a>@endforeach
                </div>
            </div>
        @endif
    </x-slot:actions>
    <x-flash />

    <ul class="nav nav-tabs mb-3" role="list">
        @foreach (\App\Modules\Listings\Http\Controllers\Admin\ListingController::TABS as $option)
            <li class="nav-item"><a @class(['nav-link', 'active' => $tab === $option]) href="{{ route('admin.listings.index', array_filter(['tab' => $option, 'type' => $type, 'q' => $search])) }}" @if ($tab === $option) aria-current="page" @endif>{{ __('listings.admin.tabs.'.$option) }}@if (($tabCount[$option] ?? 0) > 0) <span class="badge bg-secondary-lt ms-1 nf-num">{{ $tabCount[$option] }}</span>@endif</a></li>
        @endforeach
    </ul>

    <x-filter-bar :keep="['tab']">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="col-sm-auto">
            <label class="visually-hidden" for="l-type">{{ __('listings.admin.type') }}</label>
            <select id="l-type" name="type" class="form-select"><option value="">{{ __('listings.admin.all_types') }}</option>@foreach (\App\Modules\Listings\Models\Listing::TYPES as $option)<option value="{{ $option }}" @selected($type === $option)>{{ __('listings.types.'.$option) }}</option>@endforeach</select>
        </div>
        <div class="col-sm-auto">
            <label class="visually-hidden" for="l-q">{{ __('listings.admin.search') }}</label>
            <input id="l-q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('listings.admin.search') }}">
        </div>
    </x-filter-bar>

    <div class="card">
        @if ($listings->isEmpty())
            <x-empty-state icon="speakerphone" :filtered="$type !== null || $search !== null" :heading="__('listings.admin.empty.'.$tab)">{{ __('listings.admin.empty_help') }}</x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>{{ __('listings.fields.title') }}</th><th>{{ __('listings.admin.type') }}</th><th>{{ __('listings.admin.author') }}</th><th>{{ __('listings.admin.state') }}</th><th>{{ __($tab === 'pending' ? 'listings.admin.sent' : 'listings.admin.until') }}</th></tr></thead>
                    <tbody>
                        @foreach ($listings as $listing)
                            <tr>
                                <td><a href="{{ route('admin.listings.edit', $listing) }}">{{ $listing->title }}</a>@if ($listing->isFeatured()) <span class="badge bg-primary-lt ms-1">{{ __('listings.public.featured') }}</span>@endif<div class="small text-secondary">L-{{ $listing->id }}@if ($listing->category) · {{ $listing->category->nameIn(app()->getLocale()) }}@endif @if ($order = $listing->orders->first(fn ($o) => $o->cancelled_at === null)) · {{ $order->plan_name }}, {{ \App\Support\MoneyFormat::format($order->money()) }}, {{ __($order->paid_at ? 'listings.admin.paid' : 'listings.admin.unpaid') }}@endif</div></td>
                                <td>{{ __('listings.types.'.$listing->type) }}</td>
                                <td class="text-secondary">@if ($listing->reader_id){{ $listing->contact_name }}@elseif ($listing->isGuest()){{ $listing->contact_name }} <span class="badge bg-secondary-lt">{{ __('listings.admin.guest') }}</span>@else{{ __('listings.admin.newsroom') }}@endif</td>
                                <td><x-status-badge :tone="$tone[$listing->status] ?? 'neutral'">{{ __('listings.statuses.'.$listing->status) }}</x-status-badge></td>
                                <td class="text-secondary nf-num">{{ ($tab === 'pending' ? $listing->submitted_at : $listing->expires_at)?->timezone($tz)->translatedFormat('j M, H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $listings->links() }}</div>
</x-layouts.admin>
