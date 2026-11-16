<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Models\User;
use App\Modules\Platform\Access\AccessDenied;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Models\Role;

final readonly class DeleteRole
{
    public function __construct(private RoleGuard $guard) {}

    public function handle(User $actor, Role $role): void
    {
        if ($role->isSystem()) {
            throw AccessDenied::on('role', 'system_role');
        }

        if (! $this->guard->mayGrant($actor, $role)) {
            throw AccessDenied::on('role', 'cannot_grant');
        }

        activity('access')->causedBy($actor)->performedOn($role)->event('deleted')
            ->withProperties(['name' => $role->name])
            ->log('role.deleted');

        $role->delete();
    }
}
