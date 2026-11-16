@php($editing = $role->exists)
<x-layouts.admin :title="$editing ? $role->label() : __('platform.roles.create')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.roles.title') => route('admin.settings.roles.index'), $editing ? $role->label() : __('platform.roles.create')]" />
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ $editing ? route('admin.settings.roles.update', $role) : route('admin.settings.roles.store') }}" class="card" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card-body">
            @if ($role->isSystem())
                <p class="text-secondary">{{ __('platform.roles.system_text') }}</p>
            @else
                <x-form.field name="name" :label="__('platform.roles.name')" :value="$role->name" required />
            @endif

            @error('permissions')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

            <div class="row">
                @foreach ($groups as $group)
                    <fieldset class="col-sm-6 col-lg-4 mb-3">
                        <legend class="form-label">{{ $group->label() }}</legend>
                        @foreach ($group->permissions() as $permission)
                            <x-form.checkbox name="permissions[]" :value="$permission->value" :label="$permission->label()"
                                :checked="in_array($permission->value, $granted, true)"
                                :disabled="$held !== null && ! in_array($permission->value, $held, true)" />
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
            @if ($held !== null)
                <div class="form-text">{{ __('platform.roles.limited') }}</div>
            @endif
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('admin.settings.roles.index') }}" class="btn btn-ghost-secondary">{{ __('platform.confirm.cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('platform.roles.save') }}</button>
        </div>
    </form>
</x-layouts.admin>
