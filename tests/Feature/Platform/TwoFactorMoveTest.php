<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Platform\Http\Controllers\TwoFactorMoveController;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

/** The new key waiting in the session, as the page offers it. */
function pendingMoveSecret(): string
{
    return Crypt::decryptString((string) session(TwoFactorMoveController::SESSION_KEY));
}

it('moves two-factor authentication to a new app only once the new app gives a correct code', function (): void {
    $user = adminUser();
    $oldSecret = $user->two_factor_secret;
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post(route('admin.security.two-factor.move.start'))->assertRedirect(route('admin.security').'#security-2fa');
    $this->get(route('admin.security'))->assertOk()
        ->assertSee('Scanează codul cu aplicația nouă')->assertSee('<svg', false)
        ->assertSee(trim(chunk_split(pendingMoveSecret(), 4, ' ')));

    // Until the new app confirms, nothing changes: the old app and codes still sign in.
    expect($user->refresh()->two_factor_secret)->toBe($oldSecret);

    $this->post(route('admin.security.two-factor.move.confirm'), ['code' => '000000'])
        ->assertSessionHasErrorsIn('moveTwoFactor', 'code');
    expect($user->refresh()->two_factor_secret)->toBe($oldSecret);

    $newSecret = pendingMoveSecret();
    $this->post(route('admin.security.two-factor.move.confirm'), ['code' => resolve(Google2FA::class)->getCurrentOtp($newSecret)])
        ->assertRedirect(route('admin.security').'#security-2fa')->assertSessionHas('status', 'two-factor-moved');

    $user->refresh();
    expect($user->two_factor_secret)->not->toBe($oldSecret)
        ->and(twoFactorCode($user))->toBe(resolve(Google2FA::class)->getCurrentOtp($newSecret))
        ->and($user->recoveryCodes())->toHaveCount(8)->not->toContain('recovery-code-one')
        ->and(session()->has(TwoFactorMoveController::SESSION_KEY))->toBeFalse();
});

it('drops an unfinished move and keeps the current app', function (): void {
    $user = adminUser();
    $oldSecret = $user->two_factor_secret;
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post(route('admin.security.two-factor.move.start'));
    $this->delete(route('admin.security.two-factor.move.cancel'))->assertRedirect();

    expect(session()->has(TwoFactorMoveController::SESSION_KEY))->toBeFalse()
        ->and($user->refresh()->two_factor_secret)->toBe($oldSecret);
    $this->get(route('admin.security'))->assertSee('Configurează un telefon sau o aplicație nouă');
});

it('asks for the password again before a move', function (): void {
    $this->actingAs(adminUser())->post(route('admin.security.two-factor.move.start'))->assertRedirect(route('password.confirm'));
});

it('offers a move only to accounts that already use two-factor authentication', function (): void {
    $user = adminUser(twoFactor: false);
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post(route('admin.security.two-factor.move.start'))->assertRedirect();
    expect(session()->has(TwoFactorMoveController::SESSION_KEY))->toBeFalse()
        ->and(User::query()->find($user->id)?->two_factor_secret)->toBeNull();
});
