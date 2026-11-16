<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Modules\Platform\Actions\Access\SyncPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Mirror the permission catalog (App\Enums\Permission) into the database and keep the system roles in step')]
#[Signature('permissions:sync')]
final class SyncPermissionsCommand extends Command
{
    public function handle(SyncPermissions $sync): int
    {
        $result = $sync->handle();

        $this->components->info(sprintf(
            'Permissions synced: %d added, %d removed, %d system role(s) created.',
            $result->added,
            $result->removed,
            $result->rolesCreated,
        ));

        return self::SUCCESS;
    }
}
