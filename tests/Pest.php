<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Actions\Access\SyncPermissions;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\EditionSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/*
| Feature tests boot the application and run against the PostgreSQL test
| database (see phpunit.xml). Unit tests stay framework-free.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

require_once __DIR__.'/Support/content.php';

/**
 * A staff account with a role (or direct permissions) and, by default,
 * confirmed two-factor authentication, so the admin opens for it.
 *
 * @param  list<Permission>  $permissions
 */
function adminUser(?SystemRole $role = SystemRole::Owner, array $permissions = [], bool $twoFactor = true, string $password = 'a-long-staff-password'): User
{
    resolve(SyncPermissions::class)->handle();

    $user = User::factory()->create(['password' => $password]);

    if ($role instanceof SystemRole) {
        $user->assignRole($role->value);
    }

    if ($permissions !== []) {
        $user->givePermissionTo(array_map(static fn (Permission $permission): string => $permission->value, $permissions));
    }

    if ($twoFactor) {
        $encrypter = Fortify::currentEncrypter();
        $user->forceFill([
            'two_factor_secret' => $encrypter->encrypt(resolve(Google2FA::class)->generateSecretKey()),
            'two_factor_recovery_codes' => $encrypter->encrypt((string) json_encode(['recovery-code-one', 'recovery-code-two'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
    }

    return $user;
}

function twoFactorCode(User $user): string
{
    $secret = Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret);

    return resolve(Google2FA::class)->getCurrentOtp(is_string($secret) ? $secret : '');
}

/**
 * Switches on language editions, the first one being the default.
 */
function enableEditions(string ...$locales): void
{
    resolve(EditionSettings::class)->fill(['default_locale' => $locales[0], 'locales' => array_values($locales)])->save();
    app()->forgetScopedInstances();
    app()->forgetInstance(Editions::class);
}
