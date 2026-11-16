<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Models\Role;
use App\Modules\Platform\Notifications\StaffInvitation;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

function systemRole(SystemRole $role): Role
{
    return Role::query()->where('system_key', $role->value)->firstOrFail();
}

it('shows Settings only to staff who can open something in it', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))
        ->get(route('admin.dashboard'))->assertOk()->assertDontSee(route('admin.settings'));
    $this->get(route('admin.settings'))->assertForbidden();
    $this->get(route('admin.settings.users.index'))->assertForbidden();
    $this->get(route('admin.settings.roles.index'))->assertForbidden();

    $this->actingAs(adminUser(null, [Permission::UsersManage]))
        ->get(route('admin.settings'))->assertOk()
        ->assertSee(route('admin.settings.users.index'))
        ->assertDontSee(route('admin.settings.roles.index'));
});

it('invites a user who then chooses their own password', function (): void {
    Notification::fake();
    $owner = adminUser();

    $this->actingAs($owner)->post(route('admin.settings.users.store'), [
        'name' => 'Ioana Mureșan',
        'email' => 'ioana@redactie.example',
        'roles' => [systemRole(SystemRole::DeskEditor)->id],
    ])->assertRedirect(route('admin.settings.users.index'))->assertSessionHas('status', 'Invitația a fost trimisă la ioana@redactie.example.');

    $invited = User::query()->where('email', 'ioana@redactie.example')->firstOrFail();

    expect($invited->hasRole(SystemRole::DeskEditor->value))->toBeTrue();
    Notification::assertSentTo($invited, StaffInvitation::class, function (StaffInvitation $notification) use ($invited): bool {
        $mail = $notification->toMail($invited);

        return str_contains((string) $mail->subject, 'Ai un cont în administrarea')
            && str_contains((string) $mail->actionUrl, '/admin/reset-password/');
    });
    expect(Activity::query()->where('description', 'staff.invited')->where('causer_id', $owner->id)->exists())->toBeTrue();
});

it('refuses to grant a role with permissions the inviter lacks', function (): void {
    Notification::fake();

    $this->actingAs(adminUser(null, [Permission::UsersManage]))
        ->from(route('admin.settings.users.create'))
        ->post(route('admin.settings.users.store'), [
            'name' => 'Andrei Popa',
            'email' => 'andrei@redactie.example',
            'roles' => [systemRole(SystemRole::Administrator)->id],
        ])
        ->assertRedirect(route('admin.settings.users.create'))
        ->assertSessionHasErrors(['roles' => 'Nu poți acorda un rol cu permisiuni pe care nu le ai.']);

    expect(User::query()->where('email', 'andrei@redactie.example')->exists())->toBeFalse();
    Notification::assertNothingSent();
});

it('keeps at least one Owner', function (): void {
    $owner = adminUser();

    $this->actingAs($owner)
        ->put(route('admin.settings.users.update', $owner), ['name' => $owner->name, 'email' => $owner->email, 'roles' => []])
        ->assertSessionHasErrors(['roles' => 'Redacția are nevoie de cel puțin un proprietar. Adaugă alt proprietar înainte.']);

    expect($owner->fresh()?->hasRole(SystemRole::Owner->value))->toBeTrue();
});

it('lets nobody delete their own account', function (): void {
    $owner = adminUser();

    $this->actingAs($owner)->delete(route('admin.settings.users.destroy', $owner))->assertSessionHasErrors('user');

    expect($owner->fresh())->not->toBeNull();
});

it('does not let an Administrator touch an Owner', function (): void {
    $owner = adminUser();
    $administrator = adminUser(SystemRole::Administrator);

    $this->actingAs($administrator)->get(route('admin.settings.users.edit', $owner))->assertForbidden();
    $this->delete(route('admin.settings.users.destroy', $owner))->assertSessionHasErrors('user');
    $this->post(route('admin.settings.users.two-factor-reset', $owner))->assertSessionHasErrors('user');

    expect($owner->fresh()?->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

it('deletes a staff account', function (): void {
    $reporter = adminUser(SystemRole::Reporter);

    $this->actingAs(adminUser())->delete(route('admin.settings.users.destroy', $reporter))
        ->assertRedirect(route('admin.settings.users.index'));

    expect($reporter->fresh())->toBeNull();
});

it('resets the two-factor authentication of someone who lost their phone', function (): void {
    $reporter = adminUser(SystemRole::Reporter);

    $this->actingAs(adminUser())->post(route('admin.settings.users.two-factor-reset', $reporter))
        ->assertRedirect(route('admin.settings.users.edit', $reporter));

    expect($reporter->fresh()?->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and(Activity::query()->where('description', 'staff.two_factor_reset')->exists())->toBeTrue();
});

it('creates a role with chosen permissions', function (): void {
    $this->actingAs(adminUser())->post(route('admin.settings.roles.store'), [
        'name' => 'Suport clienți',
        'permissions' => [Permission::UsersManage->value],
    ])->assertRedirect(route('admin.settings.roles.index'));

    $role = Role::query()->where('name', 'Suport clienți')->firstOrFail();

    expect($role->permissions->pluck('name')->all())->toBe([Permission::UsersManage->value]);
});

it('does not let anyone give a role permissions they lack', function (): void {
    $this->actingAs(adminUser(null, [Permission::RolesManage]))
        ->post(route('admin.settings.roles.store'), ['name' => 'Sistem', 'permissions' => [Permission::SystemView->value]])
        ->assertSessionHasErrors('permissions');

    expect(Role::query()->where('name', 'Sistem')->exists())->toBeFalse();
});

it('keeps the full-access roles and the system roles fixed', function (): void {
    $owner = adminUser();

    $this->actingAs($owner)->get(route('admin.settings.roles.edit', systemRole(SystemRole::Administrator)))->assertForbidden();
    $this->delete(route('admin.settings.roles.destroy', systemRole(SystemRole::Reporter)))->assertSessionHasErrors('role');

    $this->put(route('admin.settings.roles.update', systemRole(SystemRole::Reporter)), ['name' => 'Altceva', 'permissions' => [Permission::SystemView->value]])
        ->assertRedirect(route('admin.settings.roles.index'));

    $reporter = systemRole(SystemRole::Reporter);
    expect($reporter->name)->toBe('reporter')
        ->and($reporter->label())->toBe('Reporter')
        ->and($reporter->hasPermissionTo(Permission::SystemView->value))->toBeTrue();
});

it('lists users and roles with their access in Romanian', function (): void {
    $owner = adminUser();
    adminUser(SystemRole::Reporter, twoFactor: false);

    $this->actingAs($owner)->get(route('admin.settings.users.index'))
        ->assertOk()
        ->assertSee('Proprietar')
        ->assertSee('Reporter')
        ->assertSee('Inactivă')
        ->assertSee('Invită un utilizator');

    $this->get(route('admin.settings.roles.index'))
        ->assertOk()
        ->assertSee('Rol de sistem')
        ->assertSee('Toate permisiunile');
});

it('does not let anyone change a role that holds permissions they lack', function (): void {
    $manager = adminUser(null, [Permission::RolesManage]);
    $accountant = systemRole(SystemRole::Accountant);
    $accountant->givePermissionTo(Permission::SystemView->value);

    $this->actingAs($manager)
        ->put(route('admin.settings.roles.update', $accountant), ['permissions' => []])
        ->assertSessionHasErrors(['permissions' => 'Nu poți acorda un rol cu permisiuni pe care nu le ai.']);

    expect($accountant->fresh()?->hasPermissionTo(Permission::SystemView->value))->toBeTrue();
});
