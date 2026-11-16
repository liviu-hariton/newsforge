<x-layouts.admin :title="__('platform.roles.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.roles.title')]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.settings.roles.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('platform.roles.create') }}</a>
    </x-slot:actions>

    <x-flash />
    @error('role')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('platform.roles.role') }}</th>
                        <th scope="col" class="text-end">{{ __('platform.roles.people') }}</th>
                        <th scope="col">{{ __('platform.roles.permissions') }}</th>
                        <th scope="col"><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $role)
                        <tr>
                            <td>
                                <span class="fw-medium">{{ $role->label() }}</span>
                                @if ($role->isSystem())<x-status-badge class="ms-1">{{ __('platform.roles.system') }}</x-status-badge>@endif
                            </td>
                            <td class="text-end nf-num">{{ $role->users_count }}</td>
                            <td class="text-secondary">{{ $role->holdsEverything() ? __('platform.roles.all_permissions') : trans_choice('platform.roles.permission_count', (int) $role->permissions_count) }}</td>
                            <td class="text-end text-nowrap">
                                @if (! $role->holdsEverything() && $guard->mayGrant($actor, $role))
                                    <a href="{{ route('admin.settings.roles.edit', $role) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.edit') }}" aria-label="{{ __('platform.edit_named', ['name' => $role->label()]) }}"><x-icon name="pencil" /></a>
                                @endif
                                @if (! $role->isSystem() && $guard->mayGrant($actor, $role))
                                    <x-delete-button :action="route('admin.settings.roles.destroy', $role)" :name="$role->label()"
                                        :question="trans_choice('platform.roles.confirm_delete', (int) $role->users_count, ['name' => $role->label(), 'count' => $role->users_count])"
                                        :confirm="__('platform.roles.delete')" />
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
