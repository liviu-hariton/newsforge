<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Actions\Access\DeleteStaffUser;
use App\Modules\Platform\Actions\Access\InviteStaffUser;
use App\Modules\Platform\Actions\Access\ResetTwoFactor;
use App\Modules\Platform\Actions\Access\UpdateStaffUser;
use App\Modules\Platform\Http\Requests\StaffUserRequest;
use App\Modules\Platform\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class StaffUserController
{
    public function index(Request $request, RoleGuard $guard): View
    {
        return view('platform.users.index', [
            'users' => User::query()->with('roles')->orderBy('name')->paginate($request->integer('per_page', 25))->withQueryString(),
            'guard' => $guard,
            'actor' => $this->actor($request),
        ]);
    }

    public function create(Request $request, RoleGuard $guard): View
    {
        return $this->form($request, $guard, new User);
    }

    public function store(StaffUserRequest $request, InviteStaffUser $invite): RedirectResponse
    {
        $user = $invite->handle($this->actor($request), $request->string('name')->value(), $request->string('email')->value(), $request->roleIds());

        return to_route('admin.settings.users.index')->with('status', __('platform.users.invited', ['email' => $user->email]));
    }

    public function edit(Request $request, RoleGuard $guard, User $user): View
    {
        abort_unless($guard->mayManage($this->actor($request), $user), 403);

        return $this->form($request, $guard, $user);
    }

    public function update(StaffUserRequest $request, UpdateStaffUser $update, User $user): RedirectResponse
    {
        $update->handle($this->actor($request), $user, $request->string('name')->value(), $request->string('email')->value(), $request->roleIds());

        return to_route('admin.settings.users.index')->with('status', __('platform.users.saved', ['name' => $user->name]));
    }

    public function destroy(Request $request, DeleteStaffUser $delete, User $user): RedirectResponse
    {
        $delete->handle($this->actor($request), $user);

        return to_route('admin.settings.users.index')->with('status', __('platform.users.deleted', ['name' => $user->name]));
    }

    public function resetTwoFactor(Request $request, ResetTwoFactor $reset, User $user): RedirectResponse
    {
        $reset->handle($this->actor($request), $user);

        return to_route('admin.settings.users.edit', $user)->with('status', __('platform.users.two_factor_reset_done', ['name' => $user->name]));
    }

    private function form(Request $request, RoleGuard $guard, User $user): View
    {
        $actor = $this->actor($request);
        $roles = Role::query()->with('permissions')->orderByRaw('system_key is null')->orderBy('id')->get();

        return view('platform.users.form', [
            'user' => $user,
            'roles' => $roles,
            'grantable' => $roles->filter(static fn (Role $role): bool => $guard->mayGrant($actor, $role))->pluck('id')->all(),
            'assigned' => $user->exists ? $user->roles->pluck('id')->all() : [],
            'isSelf' => $user->exists && $actor->is($user),
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
