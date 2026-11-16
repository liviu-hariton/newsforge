<?php

declare(strict_types=1);

use App\Modules\Platform\Actions\Access\SyncPermissions;

beforeEach(function (): void {
    resolve(SyncPermissions::class)->handle();
});

it('sends guests to the admin sign-in', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('Administrarea redacției')
        ->assertSee('<html lang="ro"', false)
        ->assertSee('nf-auth', false);
});

it('explains a failed sign-in in Romanian', function (): void {
    adminUser();

    $this->from('/admin/login')
        ->post('/admin/login', ['email' => 'nobody@example.ro', 'password' => 'wrong-password-here'])
        ->assertRedirect('/admin/login')
        ->assertSessionHasErrors(['email' => 'Adresa de e-mail sau parola nu se potrivesc.']);

    $this->assertGuest();
});

it('asks for the authenticator code, then opens the dashboard', function (): void {
    $user = adminUser();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'a-long-staff-password'])
        ->assertRedirect('/admin/two-factor-challenge');
    $this->assertGuest();

    $this->post('/admin/two-factor-challenge', ['code' => twoFactorCode($user)])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($user);

    $this->get('/admin')->assertOk()->assertSee('<h1 class="page-title">Panou</h1>', false);
});

it('accepts a recovery code once', function (): void {
    $user = adminUser();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'a-long-staff-password']);
    $this->post('/admin/two-factor-challenge', ['recovery_code' => 'recovery-code-one'])->assertRedirect('/admin');

    expect($user->fresh()?->recoveryCodes())->not->toContain('recovery-code-one');
});

it('keeps staff without two-factor authentication on the security page until they set it up', function (): void {
    $user = adminUser(twoFactor: false);

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'a-long-staff-password'])->assertRedirect('/admin');
    $this->get('/admin')->assertRedirect(route('admin.security'));

    // Signing in counts as a fresh password check, so the page opens directly.
    $this->get(route('admin.security'))->assertOk()->assertSee('Activează autentificarea în doi pași');

    $this->post(route('two-factor.enable'))->assertRedirect();
    $this->get(route('admin.security'))->assertOk()->assertSee('Cheie pentru introducere manuală');

    $this->post(route('two-factor.confirm'), ['code' => twoFactorCode($user->fresh() ?? $user)])->assertRedirect();

    expect($user->fresh()?->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->get('/admin')->assertOk();
});

it('lets development machines skip two-factor authentication when configured', function (): void {
    config(['newsforge.admin.two_factor_required' => false]);

    $this->actingAs(adminUser(twoFactor: false))->get('/admin')->assertOk();
});

it('asks for the password again on the security page after a while', function (): void {
    $this->actingAs(adminUser())->get(route('admin.security'))->assertRedirect(route('password.confirm'));
});

it('signs out to the admin sign-in', function (): void {
    $this->actingAs(adminUser())->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest();
});

it('has no public registration', function (): void {
    $this->get('/admin/register')->assertNotFound();
    $this->get('/register')->assertNotFound();
});

it('refuses a production install without two-factor authentication', function (): void {
    config(['newsforge.admin.two_factor_required' => false]);

    $this->artisan('app:preflight')->expectsOutputToContain('ADMIN_TWO_FACTOR_REQUIRED=true')->assertFailed();
});

it('does not treat a remember-me sign-in as a fresh password check', function (): void {
    $user = adminUser();
    $user->setRememberToken('remember-token-for-test');
    $user->save();

    $recaller = $user->getAuthIdentifier().'|remember-token-for-test|'.$user->getAuthPassword();

    $this->withCookie(auth()->guard('web')->getRecallerName(), $recaller)
        ->get(route('admin.security'))
        ->assertRedirect(route('password.confirm'));

    $this->assertAuthenticatedAs($user);
});
