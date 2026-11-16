<x-layouts.admin :title="__('platform.users.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.users.title')]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.settings.users.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('platform.users.invite') }}</a>
    </x-slot:actions>

    <x-flash />
    @error('user')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('platform.users.person') }}</th>
                        <th scope="col">{{ __('platform.users.roles') }}</th>
                        <th scope="col">{{ __('platform.security.two_factor') }}</th>
                        <th scope="col"><span class="visually-hidden">{{ __('platform.users.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        @php($manageable = $guard->mayManage($actor, $user))
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $user->name }}@if ($actor->is($user)) <span class="text-secondary">({{ __('platform.users.you') }})</span>@endif</div>
                                <div class="text-secondary">{{ $user->email }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @forelse ($user->roles as $role)
                                        <x-status-badge :tone="$role->isOwner() ? 'primary' : 'neutral'">{{ $role->label() }}</x-status-badge>
                                    @empty
                                        <span class="text-secondary">{{ __('platform.users.no_roles') }}</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                @if ($user->hasEnabledTwoFactorAuthentication())
                                    <x-status-badge tone="success">{{ __('platform.security.two_factor_on') }}</x-status-badge>
                                @else
                                    <x-status-badge tone="warning">{{ __('platform.security.two_factor_off') }}</x-status-badge>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($manageable)
                                    <a href="{{ route('admin.settings.users.edit', $user) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.edit') }}" aria-label="{{ __('platform.edit_named', ['name' => $user->name]) }}"><x-icon name="pencil" /></a>
                                    @unless ($actor->is($user))
                                        <x-delete-button :action="route('admin.settings.users.destroy', $user)" :name="$user->name"
                                            :question="__('platform.users.confirm_delete', ['name' => $user->name])"
                                            :confirm="__('platform.users.delete')" />
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-list-footer :items="$users" />
    </div>
</x-layouts.admin>
