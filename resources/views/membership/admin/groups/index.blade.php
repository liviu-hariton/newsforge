@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('membership.groups.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('membership.admin.members') => route('admin.membership.members.index'), __('membership.groups.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('membership.groups.intro') }}</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="groups-title">
                <div class="card-header"><h2 class="card-title" id="groups-title">{{ __('membership.groups.list') }}</h2></div>
                @if ($groups->isEmpty())
                    <div class="card-body"><x-empty-state icon="users">{{ __('membership.groups.none') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($groups as $group)
                            <a href="{{ route('admin.membership.groups.edit', $group) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                <span class="me-auto">
                                    <span class="d-block fw-medium">{{ $group->name }}</span>
                                    <span class="d-block text-secondary small nf-num">
                                        {{ $group->seats === null ? trans_choice('membership.groups.seats_open', $group->members_count, ['used' => $group->members_count]) : __('membership.groups.seats_used', ['used' => $group->members_count, 'seats' => $group->seats]) }}
                                        · {{ $group->ends_on ? __('membership.groups.until', ['date' => $group->ends_on->translatedFormat('j M Y')]) : __('membership.groups.no_end') }}
                                        @if ($group->ip_ranges !== []) · {{ __('membership.groups.by_network') }}@endif
                                        @if ($group->email_domains !== []) · {{ implode(', ', array_map(fn ($d) => '@'.$d, $group->email_domains)) }}@endif
                                    </span>
                                </span>
                                @if (! $group->is_active)
                                    <x-status-badge tone="neutral">{{ __('membership.groups.off') }}</x-status-badge>
                                @elseif (! $group->isCurrent())
                                    <x-status-badge tone="warning">{{ __('membership.groups.out_of_term') }}</x-status-badge>
                                @else
                                    <x-status-badge tone="success">{{ __('membership.groups.on') }}</x-status-badge>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="group-new">
                <div class="card-header"><h2 class="card-title" id="group-new">{{ __('membership.groups.add') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.membership.groups.store') }}" novalidate>
                        @csrf
                        @include('membership.admin.groups.fields', ['group' => null, 'prefix' => 'new'])
                        <button type="submit" class="btn btn-primary w-100">{{ __('membership.groups.create') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
