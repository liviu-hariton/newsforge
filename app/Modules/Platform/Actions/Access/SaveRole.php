<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Platform\Access\AccessDenied;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Models\Role;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates or changes a role. System roles keep their name; Owner and
 * Administrator always hold every permission, so theirs cannot change.
 */
final readonly class SaveRole
{
    public function __construct(
        private RoleGuard $guard,
        private ConnectionInterface $db,
    ) {}

    /**
     * @param  list<string>  $permissions
     */
    public function handle(User $actor, ?Role $role, string $name, array $permissions): Role
    {
        $permissions = array_values(array_intersect($permissions, Permission::values()));

        if ($role?->holdsEverything() === true) {
            throw AccessDenied::on('permissions', 'full_access_fixed');
        }

        // Changing an existing role needs the same right as granting it: someone who
        // lacks its permissions may not strip or reshape them either.
        if ($role instanceof Role && ! $this->guard->mayGrant($actor, $role)) {
            throw AccessDenied::on('permissions', 'cannot_grant');
        }

        if (! $this->guard->mayAuthor($actor, $permissions)) {
            throw AccessDenied::on('permissions', 'cannot_author');
        }

        $saved = $this->db->transaction(function () use ($role, $name, $permissions): Role {
            $role ??= new Role(['guard_name' => SyncPermissions::GUARD]);

            if (! $role->isSystem()) {
                $role->name = $name;
            }

            $role->save();
            $role->syncPermissions($permissions);

            return $role;
        });

        activity('access')->causedBy($actor)->performedOn($saved)->event($saved->wasRecentlyCreated ? 'created' : 'updated')
            ->withProperties(['permissions' => $permissions])
            ->log('role.saved');

        return $saved;
    }
}
