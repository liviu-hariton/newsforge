<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Install;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Actions\Access\SyncPermissions;
use Illuminate\Database\ConnectionInterface;

/** The newsroom's first account, an Owner. Two-factor authentication is set up at its first sign-in. */
final readonly class CreateOwner
{
    public function __construct(
        private SyncPermissions $permissions,
        private ConnectionInterface $db,
    ) {}

    public function handle(string $name, string $email, string $password): User
    {
        $this->permissions->handle();

        return $this->db->transaction(static function () use ($name, $email, $password): User {
            $owner = User::query()->create(['name' => $name, 'email' => $email, 'password' => $password, 'email_verified_at' => now()]);
            $owner->assignRole(SystemRole::Owner->value);

            return $owner;
        });
    }
}
