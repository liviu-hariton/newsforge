<?php

declare(strict_types=1);

use App\Enums\Permission as PermissionName;
use App\Enums\PermissionGroup;
use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Access\RoleGuard;
use App\Modules\Platform\Actions\Access\SyncPermissions;
use App\Modules\Platform\Models\Role;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    resolve(SyncPermissions::class)->handle();
});

it('mirrors the catalog and creates every system role', function (): void {
    expect(Permission::query()->pluck('name')->sort()->values()->all())->toBe(collect(PermissionName::values())->sort()->values()->all())
        ->and(Role::query()->whereNotNull('system_key')->count())->toBe(count(SystemRole::cases()));

    $again = resolve(SyncPermissions::class)->handle();

    expect([$again->added, $again->removed, $again->rolesCreated])->toBe([0, 0, 0]);
});

it('gives Owner and Administrator every permission, even after one is taken away', function (): void {
    $administrator = Role::query()->where('system_key', SystemRole::Administrator->value)->firstOrFail();
    $administrator->revokePermissionTo(PermissionName::UsersManage->value);

    resolve(SyncPermissions::class)->handle();

    foreach ([SystemRole::Owner, SystemRole::Administrator] as $systemRole) {
        $role = Role::query()->where('system_key', $systemRole->value)->firstOrFail();
        expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(collect(PermissionName::values())->sort()->values()->all());
    }
});

it('does not give back a permission the owner took from another role', function (): void {
    $reporter = Role::query()->where('system_key', SystemRole::Reporter->value)->firstOrFail();
    $reporter->givePermissionTo(PermissionName::SystemView->value);
    $reporter->revokePermissionTo(PermissionName::SystemView->value);

    resolve(SyncPermissions::class)->handle();

    expect($reporter->fresh()?->hasPermissionTo(PermissionName::SystemView->value))->toBeFalse();
});

it('deletes permissions that left the catalog', function (): void {
    Permission::query()->create(['name' => 'retired.permission', 'guard_name' => 'web']);

    expect(resolve(SyncPermissions::class)->handle()->removed)->toBe(1)
        ->and(Permission::query()->where('name', 'retired.permission')->exists())->toBeFalse();
});

it('labels every permission, group and system role in Romanian and English', function (string $locale): void {
    app()->setLocale($locale);

    foreach (PermissionName::cases() as $permission) {
        expect($permission->label())->not->toBe($permission->value);
    }

    foreach (PermissionGroup::cases() as $group) {
        expect($group->label())->not->toStartWith('permissions.')
            ->and($group->permissions())->not->toBeEmpty();
    }

    foreach (SystemRole::cases() as $role) {
        expect($role->label())->not->toStartWith('permissions.');
    }
})->with(['ro', 'en']);

it('lets only someone holding a role’s permissions write or grant it', function (): void {
    $guard = resolve(RoleGuard::class);
    $manager = User::factory()->create();
    $manager->givePermissionTo([PermissionName::RolesManage->value, PermissionName::UsersManage->value]);

    $narrow = Role::query()->create(['name' => 'Ajutor', 'guard_name' => 'web']);
    $narrow->givePermissionTo(PermissionName::UsersManage->value);
    $wide = Role::query()->create(['name' => 'Sistem', 'guard_name' => 'web']);
    $wide->givePermissionTo(PermissionName::SystemView->value);

    expect($guard->mayAuthor($manager, [PermissionName::UsersManage->value]))->toBeTrue()
        ->and($guard->mayAuthor($manager, [PermissionName::SystemView->value]))->toBeFalse()
        ->and($guard->mayGrant($manager, $narrow))->toBeTrue()
        ->and($guard->mayGrant($manager, $wide))->toBeFalse();
});

it('keeps Owners in the hands of Owners', function (): void {
    $guard = resolve(RoleGuard::class);
    $owner = adminUser(SystemRole::Owner, twoFactor: false);
    $administrator = adminUser(SystemRole::Administrator, twoFactor: false);
    $ownerRole = Role::query()->where('system_key', SystemRole::Owner->value)->firstOrFail();

    expect($guard->mayGrant($administrator, $ownerRole))->toBeFalse()
        ->and($guard->mayManage($administrator, $owner))->toBeFalse()
        ->and($guard->mayGrant($owner, $ownerRole))->toBeTrue()
        ->and($guard->mayManage($owner, $administrator))->toBeTrue();
});

it('does not let anyone manage an account that holds more than they do', function (): void {
    $guard = resolve(RoleGuard::class);
    $helper = User::factory()->create();
    $helper->givePermissionTo(PermissionName::UsersManage->value);
    $administrator = adminUser(SystemRole::Administrator, twoFactor: false);
    $reporter = User::factory()->create();

    expect($guard->mayManage($helper, $administrator))->toBeFalse()
        ->and($guard->mayManage($helper, $reporter))->toBeTrue()
        ->and($guard->mayManage($administrator, $helper))->toBeTrue();
});

it('knows the last Owner', function (): void {
    $guard = resolve(RoleGuard::class);
    $first = adminUser(SystemRole::Owner, twoFactor: false);

    expect($guard->isLastOwner($first))->toBeTrue();

    adminUser(SystemRole::Owner, twoFactor: false);

    expect($guard->isLastOwner($first))->toBeFalse();
});

it('opens Horizon to staff who may view the system', function (): void {
    $reporter = adminUser(SystemRole::Reporter, twoFactor: false);
    $administrator = adminUser(SystemRole::Administrator, twoFactor: false);

    expect(Gate::forUser($reporter)->allows('viewHorizon'))->toBeFalse()
        ->and(Gate::forUser($administrator)->allows('viewHorizon'))->toBeTrue()
        ->and(Gate::allows('viewHorizon'))->toBeFalse();
});
