@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
@endphp
<x-layouts.admin :title="$reader?->email ?? $membership->number">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.members') => route('admin.membership.members.index'), (string) $membership->number]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $membership->plan->name }} · {{ MoneyFormat::format($membership->money()) }} / {{ $membership->interval->every($membership->interval_count) }}</x-slot:subtitle>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-7">
            <section class="card">
                <div class="card-header"><h2 class="card-title">{{ __('membership.admin.events') }}</h2></div>
                <ul class="list-group list-group-flush">
                    @foreach ($events as $event)
                        <li class="list-group-item d-flex justify-content-between gap-3">
                            <span>{{ __('membership.admin.event_types.'.$event->type) }}@if ($event->note)<span class="d-block small text-secondary">{{ $event->note }}</span>@endif</span>
                            <span class="nf-num text-secondary text-nowrap">{{ $event->created_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="card">
                <div class="card-body">
                    <dl class="nf-facts mb-3">
                        <dt>{{ __('membership.account.status') }}</dt><dd><x-status-badge :tone="$membership->status->tone()">{{ $membership->status->label() }}</x-status-badge></dd>
                        <dt>{{ __('membership.admin.since') }}</dt><dd class="nf-num">{{ $membership->started_at?->timezone($tz)->translatedFormat('j M Y') }}</dd>
                        <dt>{{ __('membership.admin.next') }}</dt><dd class="nf-num">{{ $membership->current_period_end?->timezone($tz)->translatedFormat('j M Y') ?? '—' }}</dd>
                        <dt>{{ __('membership.admin.auto_renew') }}</dt><dd>{{ $membership->auto_renew ? __('membership.admin.yes') : __('membership.admin.no') }}</dd>
                        @if ($membership->last_failure)<dt>{{ __('membership.statuses.past_due') }}</dt><dd>{{ $membership->last_failure }}</dd>@endif
                    </dl>
                    @if ($membership->status !== \App\Modules\Membership\Data\MembershipStatus::Cancelled)
                        <form method="POST" action="{{ route('admin.membership.members.cancel', $membership) }}" data-confirm="{{ __('membership.admin.stop_confirm') }}" data-confirm-button="{{ __('membership.admin.stop') }}">@csrf<button type="submit" class="btn btn-ghost-danger w-100">{{ __('membership.admin.stop') }}</button></form>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
