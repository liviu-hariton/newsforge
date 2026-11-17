@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
@endphp
<x-layouts.admin :title="__('membership.admin.donations')">
    <x-slot:subtitle>@foreach ($monthly as $row){{ __('membership.admin.monthly_totals', ['donors' => $row->donors, 'amount' => MoneyFormat::format(\Brick\Money\Money::ofMinor((int) $row->amount, $row->currency))]) }}@if (! $loop->last) · @endif @endforeach</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>{{ __('membership.admin.donor') }}</th><th class="text-end">{{ __('membership.account.amount') }}</th><th>{{ __('membership.donate.frequency') }}</th><th>{{ __('membership.account.status') }}</th><th>{{ __('membership.account.date') }}</th></tr></thead>
                        <tbody>
                            @forelse ($donations as $donation)
                                <tr>
                                    <td>{{ $donation->name }}<div class="small text-secondary">{{ $donation->email }}</div></td>
                                    <td class="text-end nf-num">{{ MoneyFormat::format($donation->money()) }}</td>
                                    <td>{{ __('membership.donate.frequencies.'.$donation->frequency) }}</td>
                                    <td>{{ __('membership.admin.donation_statuses.'.$donation->status) }}</td>
                                    <td class="nf-num">{{ ($donation->last_paid_at ?? $donation->created_at)->timezone($tz)->translatedFormat('j M Y') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-secondary">{{ __('membership.admin.no_donations') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-3">{{ $donations->links() }}</div>
        </div>
        <div class="col-12 col-xl-4">
            @can('membership.manage')
                <form method="POST" action="{{ route('admin.membership.donations.settings') }}" class="card" novalidate>
                    @csrf @method('PUT')
                    <div class="card-body">
                        <h2 class="card-title">{{ __('membership.admin.donation_settings') }}</h2>
                        <x-form.switch name="enabled" :label="__('membership.admin.donations_enabled')" :checked="$settings->enabled" />
                        <x-form.field name="amounts" :label="__('membership.admin.donation_amounts')" :value="$settings->amounts" :help="__('membership.admin.donation_amounts_help')" required />
                        <x-form.field name="minimum" type="number" min="1" :label="__('membership.admin.donation_minimum')" :value="$settings->minimum" required />
                        <x-form.switch name="monthly" :label="__('membership.admin.donation_monthly')" :checked="$settings->monthly" />
                        <x-form.switch name="supporters_page" :label="__('membership.admin.supporters_page')" :checked="$settings->supporters_page" />
                        <button type="submit" class="btn">{{ __('membership.admin.save') }}</button>
                    </div>
                </form>
            @endcan
        </div>
    </div>
</x-layouts.admin>
