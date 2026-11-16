<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Models\User;
use App\Modules\Platform\Access\AccessDenied;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Models\Role;
use App\Modules\Platform\Notifications\StaffInvitation;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

/**
 * Creates a staff account and emails the person a link to choose their own
 * password. Nobody else ever knows it.
 */
final readonly class InviteStaffUser
{
    public function __construct(
        private RoleGuard $guard,
        private ConnectionInterface $db,
        private PasswordBrokerManager $passwords,
    ) {}

    /**
     * @param  list<int>  $roleIds
     */
    public function handle(User $actor, string $name, string $email, array $roleIds): User
    {
        $roles = Role::query()->whereKey($roleIds)->get();

        foreach ($roles as $role) {
            if (! $this->guard->mayGrant($actor, $role)) {
                throw AccessDenied::on('roles', 'cannot_grant');
            }
        }

        $user = $this->db->transaction(function () use ($name, $email, $roles): User {
            $user = User::query()->create(['name' => $name, 'email' => $email, 'password' => Str::password(40)]);
            $user->syncRoles($roles);

            return $user;
        });

        $user->notify(new StaffInvitation($this->passwords->broker()->createToken($user)));

        activity('access')->causedBy($actor)->performedOn($user)->event('created')
            ->withProperties(['roles' => $roles->pluck('name')->all()])
            ->log('staff.invited');

        return $user;
    }
}
