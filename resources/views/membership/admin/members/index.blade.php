@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
@endphp
<x-layouts.admin :title="__('membership.admin.members')">
    <x-slot:subtitle>@foreach ($totals as $total){{ __('membership.admin.totals', ['members' => $total->members, 'amount' => MoneyFormat::format(\Brick\Money\Money::ofMinor((int) $total->amount, $total->currency))]) }}@if (! $loop->last) · @endif @endforeach</x-slot:subtitle>
    <x-slot:actions>
        <a href="{{ route('admin.membership.donations.index') }}" class="btn">{{ __('membership.admin.donations') }}</a>
        @can('membership.manage')<a href="{{ route('admin.membership.prompts.index') }}" class="btn">{{ __('membership.admin.prompts') }}</a><a href="{{ route('admin.membership.groups.index') }}" class="btn">{{ __('membership.groups.title') }}</a><a href="{{ route('admin.membership.plans.index') }}" class="btn">{{ __('membership.admin.plans') }}</a>@endcan
    </x-slot:actions>
    <x-flash />
    <form method="GET" class="d-flex gap-2 mb-3">
        <label class="visually-hidden" for="members-status">{{ __('membership.account.status') }}</label>
        <select id="members-status" name="status" class="form-select" style="max-width: 16rem">
            <option value="">{{ __('membership.admin.all') }}</option>
            @foreach (\App\Modules\Membership\Data\MembershipStatus::cases() as $case)@continue($case->value === 'pending')<option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>@endforeach
        </select>
        <button type="submit" class="btn">{{ __('newsletters.admin.search') }}</button>
    </form>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('membership.admin.member') }}</th><th>{{ __('membership.account.plan') }}</th><th>{{ __('membership.account.status') }}</th><th>{{ __('membership.admin.since') }}</th><th>{{ __('membership.admin.next') }}</th></tr></thead>
                <tbody>
                    @forelse ($memberships as $membership)
                        <tr>
                            <td><a href="{{ route('admin.membership.members.show', $membership) }}" class="fw-medium">{{ $emails[$membership->reader_id] ?? '—' }}</a><div class="small text-secondary nf-num">{{ $membership->number }}</div></td>
                            <td>{{ $membership->plan->name }} · <span class="nf-num">{{ MoneyFormat::format($membership->money()) }}</span></td>
                            <td><x-status-badge :tone="$membership->status->tone()">{{ $membership->status->label() }}</x-status-badge></td>
                            <td class="nf-num">{{ $membership->started_at?->timezone($tz)->translatedFormat('j M Y') }}</td>
                            <td class="nf-num">{{ $membership->status->grantsAccess() && ! $membership->cancel_at_period_end ? $membership->current_period_end?->timezone($tz)->translatedFormat('j M Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">{{ __('membership.admin.no_members') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $memberships->links() }}</div>
</x-layouts.admin>
