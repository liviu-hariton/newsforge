<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Enums\PermissionGroup;
use App\Models\User;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Actions\Access\DeleteRole;
use App\Modules\Platform\Actions\Access\SaveRole;
use App\Modules\Platform\Http\Requests\RoleRequest;
use App\Modules\Platform\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RoleController
{
    public function index(Request $request, RoleGuard $guard): View
    {
        return view('platform.roles.index', [
            'roles' => Role::query()->withCount(['users', 'permissions'])->with('permissions')->orderByRaw('system_key is null')->orderBy('id')->get(),
            'guard' => $guard,
            'actor' => $this->actor($request),
        ]);
    }

    public function create(Request $request, RoleGuard $guard): View
    {
        return $this->form($request, $guard, new Role);
    }

    public function store(RoleRequest $request, SaveRole $save): RedirectResponse
    {
        $role = $save->handle($this->actor($request), null, $request->string('name')->value(), $request->permissionNames());

        return to_route('admin.settings.roles.index')->with('status', __('platform.roles.saved', ['name' => $role->label()]));
    }

    public function edit(Request $request, RoleGuard $guard, Role $role): View
    {
        abort_if($role->holdsEverything() || ! $guard->mayGrant($this->actor($request), $role), 403);

        return $this->form($request, $guard, $role);
    }

    public function update(RoleRequest $request, SaveRole $save, Role $role): RedirectResponse
    {
        $save->handle($this->actor($request), $role, $request->string('name')->value(), $request->permissionNames());

        return to_route('admin.settings.roles.index')->with('status', __('platform.roles.saved', ['name' => $role->label()]));
    }

    public function destroy(Request $request, DeleteRole $delete, Role $role): RedirectResponse
    {
        $label = $role->label();
        $delete->handle($this->actor($request), $role);

        return to_route('admin.settings.roles.index')->with('status', __('platform.roles.deleted', ['name' => $label]));
    }

    private function form(Request $request, RoleGuard $guard, Role $role): View
    {
        $actor = $this->actor($request);

        return view('platform.roles.form', [
            'role' => $role,
            'groups' => PermissionGroup::cases(),
            'held' => $guard->isOwner($actor) ? null : $guard->heldPermissions($actor),
            'granted' => $role->exists ? $role->permissions->pluck('name')->all() : [],
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
