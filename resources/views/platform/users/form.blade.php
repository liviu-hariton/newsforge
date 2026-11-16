@php($editing = $user->exists)
<x-layouts.admin :title="$editing ? $user->name : __('platform.users.invite')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.users.title') => route('admin.settings.users.index'), $editing ? $user->name : __('platform.users.invite')]" />
    </x-slot:breadcrumbs>

    <x-flash />
    @error('user')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="row row-cards">
        <div @class(['col-12', 'col-lg-8 col-xxl-9' => $editing && ! $isSelf])>
            <form method="POST" action="{{ $editing ? route('admin.settings.users.update', $user) : route('admin.settings.users.store') }}" class="card" novalidate>
                @csrf
                @if ($editing) @method('PUT') @endif
                <div class="card-body">
                    @unless ($editing)
                        <p class="text-secondary">{{ __('platform.users.invite_text') }}</p>
                    @endunless
                    <div class="row">
                        <div class="col-md-6"><x-form.field name="name" :label="__('platform.security.name')" :value="$user->name" autocomplete="off" required /></div>
                        <div class="col-md-6"><x-form.field name="email" type="email" :label="__('platform.security.email')" :value="$user->email" autocomplete="off" required /></div>
                    </div>

                    <fieldset @error('roles') aria-describedby="f-roles-error" @enderror>
                        <legend class="form-label">{{ __('platform.users.roles') }}</legend>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-xxl-3">
                        @foreach ($roles as $role)
                            <div class="col">
                            <x-form.checkbox name="roles[]" :value="$role->id" :label="$role->label()" :checked="in_array($role->id, $assigned, true)"
                                :disabled="! in_array($role->id, $grantable, true)"
                                :help="$role->holdsEverything() ? __('platform.roles.all_permissions') : trans_choice('platform.roles.permission_count', $role->permissions->count())" />
                            @if (! in_array($role->id, $grantable, true) && in_array($role->id, $assigned, true))
                                {{-- A role this person cannot grant stays as it is: a disabled box would not submit. --}}
                                <input type="hidden" name="roles[]" value="{{ $role->id }}">
                            @endif
                            </div>
                        @endforeach
                        </div>
                        @error('roles')<div class="invalid-feedback d-block" id="f-roles-error">{{ $message }}</div>@enderror
                        @if (count($grantable) < $roles->count())
                            <div class="form-text">{{ __('platform.users.roles_limited') }}</div>
                        @endif
                    </fieldset>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.settings.users.index') }}" class="btn btn-ghost-secondary">{{ __('platform.confirm.cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ $editing ? __('platform.users.save') : __('platform.users.send_invite') }}</button>
                </div>
            </form>
        </div>

        @if ($editing && ! $isSelf)
            <div class="col-12 col-lg-4 col-xxl-3">
                <section class="card" aria-labelledby="user-2fa">
                    <div class="card-header"><h2 class="card-title" id="user-2fa">{{ __('platform.security.two_factor') }}</h2></div>
                    <div class="card-body">
                        @if ($user->hasEnabledTwoFactorAuthentication())
                            <p class="text-secondary">{{ __('platform.users.two_factor_reset_text', ['name' => $user->name]) }}</p>
                            <form method="POST" action="{{ route('admin.settings.users.two-factor-reset', $user) }}"
                                  data-confirm="{{ __('platform.users.two_factor_reset_confirm', ['name' => $user->name]) }}"
                                  data-confirm-button="{{ __('platform.users.two_factor_reset') }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost-danger">{{ __('platform.users.two_factor_reset') }}</button>
                            </form>
                        @else
                            <x-status-badge tone="warning">{{ __('platform.security.two_factor_off') }}</x-status-badge>
                            <p class="text-secondary mt-2 mb-0">{{ __('platform.users.two_factor_pending', ['name' => $user->name]) }}</p>
                        @endif
                    </div>
                </section>
            </div>
        @endif
    </div>
</x-layouts.admin>
