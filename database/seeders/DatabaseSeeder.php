<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Actions\Access\SyncPermissions;
use App\Modules\Platform\Install\InstallState;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(SyncPermissions $permissions): void
    {
        $permissions->handle();

        if (! app()->environment('local', 'testing')) {
            return;
        }

        // Development sign-in only (never seeded in production):
        // owner@newsforge.test / password-for-local-dev
        $owner = User::query()->firstOrCreate(
            ['email' => 'owner@newsforge.test'],
            ['name' => 'Proprietar Demo', 'password' => 'password-for-local-dev', 'email_verified_at' => now()],
        );
        $owner->syncRoles([SystemRole::Owner->value]);

        resolve(InstallState::class)->markInstalled();
    }
}
