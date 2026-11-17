<x-layouts.admin :title="__('audience.admin.groups')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('audience.admin.title') => route('admin.readers.index'), __('audience.admin.groups')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('audience.admin.groups_intro') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('admin.readers.groups.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('audience.admin.new_group') }}</a></x-slot:actions>
    <x-flash />
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('audience.admin.group_name') }}</th><th>{{ __('audience.admin.email_domain') }}</th><th class="text-end">{{ __('audience.admin.members') }}</th></tr></thead>
                <tbody>
                    @forelse ($groups as $group)
                        <tr>
                            <td><a href="{{ route('admin.readers.groups.edit', $group) }}" class="fw-medium">{{ $group->name }}</a>@if ($group->description)<div class="small text-secondary">{{ $group->description }}</div>@endif</td>
                            <td>{{ $group->email_domain ? '@'.$group->email_domain : '—' }}</td>
                            <td class="text-end nf-num">{{ $group->members_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-secondary">{{ __('audience.admin.no_groups') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
