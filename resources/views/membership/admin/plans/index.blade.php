@php use App\Support\MoneyFormat; @endphp
<x-layouts.admin :title="__('membership.admin.plans')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.members') => route('admin.membership.members.index'), __('membership.admin.plans')]" /></x-slot:breadcrumbs>
    <x-slot:actions><a href="{{ route('admin.membership.groups.index') }}" class="btn">{{ __('membership.groups.title') }}</a><a href="{{ route('admin.membership.paywall') }}" class="btn">{{ __('membership.admin.paywall') }}</a><a href="{{ route('admin.membership.plans.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('membership.admin.new_plan') }}</a></x-slot:actions>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>{{ __('membership.admin.name') }}</th><th>{{ __('membership.admin.interval') }}</th><th>{{ __('membership.admin.prices') }}</th><th class="text-end">{{ __('membership.admin.active_members') }}</th></tr></thead>
                        <tbody>
                            @forelse ($plans as $plan)
                                <tr>
                                    <td><a href="{{ route('admin.membership.plans.edit', $plan) }}" class="fw-medium">{{ $plan->name }}</a>@unless ($plan->is_active) <span class="badge bg-secondary-lt ms-1">{{ __('membership.admin.inactive') }}</span>@endunless</td>
                                    <td>{{ $plan->interval_count }} × {{ $plan->interval->label() }}</td>
                                    <td class="nf-num">{{ collect($plan->prices)->map(fn (int $minor, string $currency): string => MoneyFormat::format(\Brick\Money\Money::ofMinor($minor, $currency)))->join(' · ') }}</td>
                                    <td class="text-end nf-num">{{ $members[$plan->id] ?? 0 }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-secondary">{{ __('membership.admin.no_plans') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <form method="POST" action="{{ route('admin.membership.invoicing') }}" class="card mb-3" novalidate>
                @csrf @method('PUT')
                <div class="card-body">
                    <h2 class="card-title">{{ __('membership.admin.invoicing') }}</h2>
                    <p class="text-secondary small">{{ __('membership.admin.invoicing_help') }}</p>
                    <x-form.field name="vat_percent" type="number" step="0.01" min="0" max="30" :label="__('membership.admin.vat_percent')" :value="$invoicing->vat_percent" :help="__('membership.admin.vat_percent_help')" required />
                    <x-form.field name="line" :label="__('membership.admin.invoice_line')" :value="$invoicing->line" :help="__('membership.admin.invoice_line_help')" required />
                    <button type="submit" class="btn">{{ __('membership.admin.save') }}</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.membership.settings') }}" class="card" novalidate>
                @csrf @method('PUT')
                <div class="card-body">
                    <h2 class="card-title">{{ __('membership.admin.dunning') }}</h2>
                    <p class="text-secondary small">{{ __('membership.admin.dunning_help') }}</p>
                    <x-form.field name="retry_days" :label="__('membership.admin.retry_days')" :value="$settings->retry_days" required />
                    <x-form.field name="after_failures" type="select" :label="__('membership.admin.after_failures')">
                        @foreach (['cancel', 'pause'] as $after)<option value="{{ $after }}" @selected($settings->after_failures === $after)>{{ __('membership.admin.after.'.$after) }}</option>@endforeach
                    </x-form.field>
                    <button type="submit" class="btn">{{ __('membership.admin.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
