<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Enums\Permission as PermissionName;
use App\Enums\SystemRole;
use App\Modules\Platform\Models\Role;
use Illuminate\Database\ConnectionInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Mirrors App\Enums\Permission into the `permissions` table and keeps the
 * system roles in step. Idempotent: the deploy runs it on every release.
 *
 * - New permissions are added; permissions removed from the enum are deleted
 *   (their grants go with them).
 * - Missing system roles are created with their default permissions.
 * - A new permission goes to the system roles whose defaults include it, once:
 *   a grant the owner later removes is not given back.
 * - Owner and Administrator always end up with the whole catalog.
 */
final readonly class SyncPermissions
{
    public const string GUARD = 'web';

    public function __construct(
        private ConnectionInterface $db,
        private PermissionRegistrar $registrar,
    ) {}

    public function handle(): SyncResult
    {
        $result = $this->db->transaction(function (): SyncResult {
            $wanted = PermissionName::values();
            $existing = array_values(array_filter(Permission::query()->where('guard_name', self::GUARD)->pluck('name')->all(), is_string(...)));

            $added = array_values(array_diff($wanted, $existing));
            $removed = array_values(array_diff($existing, $wanted));

            foreach ($added as $name) {
                Permission::query()->create(['name' => $name, 'guard_name' => self::GUARD]);
            }

            Permission::query()->where('guard_name', self::GUARD)->whereIn('name', $removed)->delete();

            $created = $this->createMissingSystemRoles();
            $this->grantNewPermissionsToDefaults($added, $created);
            $this->topUpFullAccessRoles();

            return new SyncResult(added: count($added), removed: count($removed), rolesCreated: count($created));
        });

        $this->registrar->forgetCachedPermissions();

        return $result;
    }

    /**
     * @return list<SystemRole>
     */
    private function createMissingSystemRoles(): array
    {
        $created = [];

        foreach (SystemRole::cases() as $systemRole) {
            $role = Role::query()->firstOrCreate(
                ['system_key' => $systemRole->value],
                ['name' => $systemRole->value, 'guard_name' => self::GUARD],
            );

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(array_map(static fn (PermissionName $p): string => $p->value, $systemRole->defaultPermissions()));
                $created[] = $systemRole;
            }
        }

        return $created;
    }

    /**
     * @param  list<string>  $added
     * @param  list<SystemRole>  $created  roles that already received all their defaults
     */
    private function grantNewPermissionsToDefaults(array $added, array $created): void
    {
        foreach ($added as $name) {
            foreach (PermissionName::from($name)->defaultRoles() as $systemRole) {
                if (in_array($systemRole, $created, true)) {
                    continue;
                }

                Role::query()->where('system_key', $systemRole->value)->first()?->givePermissionTo($name);
            }
        }
    }

    private function topUpFullAccessRoles(): void
    {
        $all = Permission::query()->where('guard_name', self::GUARD)->pluck('name')->all();

        Role::query()
            ->whereIn('system_key', [SystemRole::Owner->value, SystemRole::Administrator->value])
            ->each(static fn (Role $role): Role => $role->syncPermissions($all));
    }
}
