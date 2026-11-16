<?php

declare(strict_types=1);

namespace App\Modules\Platform\Access;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Models\Role;

/**
 * No privilege escalation by proxy. Anyone who may write or grant roles
 * could otherwise hand out, or give themselves, permissions they lack. So,
 * for everyone but an Owner:
 *
 * - a role may only be written with permissions the author holds;
 * - a role may only be granted if its permissions are a subset of the granter's;
 * - an account may only be managed if it holds nothing the manager lacks;
 * - Owners are granted and managed only by Owners.
 *
 * And for everyone: the last Owner cannot lose the role or be deleted.
 * Checked when the action runs; screens hide what is not allowed.
 */
final class RoleGuard
{
    public function isOwner(User $user): bool
    {
        return $user->hasRole(SystemRole::Owner->value);
    }

    /**
     * @return list<string>
     */
    public function heldPermissions(User $user): array
    {
        return array_values($user->getAllPermissions()->pluck('name')->map(static fn (mixed $name): string => is_string($name) ? $name : '')->all());
    }

    /**
     * @param  list<string>  $permissions
     */
    public function mayAuthor(User $author, array $permissions): bool
    {
        return $this->isOwner($author) || array_diff($permissions, $this->heldPermissions($author)) === [];
    }

    public function mayGrant(User $granter, Role $role): bool
    {
        if ($this->isOwner($granter)) {
            return true;
        }

        if ($role->isOwner()) {
            return false;
        }

        return $this->mayAuthor($granter, $this->permissionNames($role));
    }

    /**
     * May the actor edit, delete or reset the access of this account?
     */
    public function mayManage(User $actor, User $target): bool
    {
        if ($this->isOwner($actor)) {
            return true;
        }

        if ($this->isOwner($target)) {
            return false;
        }

        return array_diff($this->heldPermissions($target), $this->heldPermissions($actor)) === [];
    }

    public function isLastOwner(User $user): bool
    {
        return $this->isOwner($user) && User::role(SystemRole::Owner->value)->count() <= 1;
    }

    /**
     * @return list<string>
     */
    private function permissionNames(Role $role): array
    {
        return array_values($role->permissions->pluck('name')->map(static fn (mixed $name): string => is_string($name) ? $name : '')->all());
    }
}
