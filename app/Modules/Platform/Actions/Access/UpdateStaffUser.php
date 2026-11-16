<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Access\AccessDenied;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Models\Role;
use Illuminate\Database\ConnectionInterface;

final readonly class UpdateStaffUser
{
    public function __construct(
        private RoleGuard $guard,
        private ConnectionInterface $db,
    ) {}

    /**
     * @param  list<int>  $roleIds
     */
    public function handle(User $actor, User $target, string $name, string $email, array $roleIds): void
    {
        if (! $this->guard->mayManage($actor, $target)) {
            throw AccessDenied::on('roles', 'cannot_manage');
        }

        $before = array_map(intval(...), $target->roles->modelKeys());
        $wanted = Role::query()->whereKey($roleIds)->get();

        foreach ($wanted->whereNotIn('id', $before) as $added) {
            if (! $this->guard->mayGrant($actor, $added)) {
                throw AccessDenied::on('roles', 'cannot_grant');
            }
        }

        $losesOwner = $this->guard->isOwner($target) && $wanted->doesntContain(fn (Role $role): bool => $role->system_key === SystemRole::Owner);

        if ($losesOwner && $this->guard->isLastOwner($target)) {
            throw AccessDenied::on('roles', 'last_owner');
        }

        $this->db->transaction(function () use ($target, $name, $email, $wanted): void {
            $target->forceFill(['name' => $name, 'email' => $email])->save();
            $target->syncRoles($wanted);
        });

        activity('access')->causedBy($actor)->performedOn($target)->event('updated')
            ->withProperties(['roles' => $wanted->pluck('name')->all()])
            ->log('staff.updated');
    }
}
