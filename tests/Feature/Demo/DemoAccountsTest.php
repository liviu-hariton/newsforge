<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Audience\Models\Reader;
use App\Modules\Platform\Actions\Access\SyncPermissions;
use App\Support\Demo\DemoAccounts;
use Illuminate\Support\Facades\Hash;

/*
| The demo install's shared owner and reader: built with the demo newsroom,
| printed on every page with one-click sign-ins, and protected from the writes
| that would lock the next visitor out. None of it exists on any other install.
*/
function demoInstall(): DemoAccounts
{
    config(['newsforge.demo.install' => true]);
    resolve(SyncPermissions::class)->handle();
    $accounts = resolve(DemoAccounts::class);
    $accounts->ensure();

    return $accounts;
}

it('stays out of every other install', function (): void {
    $story = publishedArticle();

    $this->get('/'.$story->slug)->assertOk()->assertDontSee('nf-demo', false)->assertDontSee('gazeta-deltei-demo');
    $this->get(route('login'))->assertOk()->assertDontSee('nf-demo', false);
    $this->post(route('demo.sign-in', ['role' => 'owner']))->assertNotFound();
    $this->post(route('demo.sign-in', ['role' => 'reader']))->assertNotFound();
});

it('prints the shared sign-ins on the public site, the sign-in screen and the admin', function (): void {
    demoInstall();
    $story = publishedArticle();

    $this->get('/'.$story->slug)->assertOk()
        ->assertSee('proprietar@gazeta-deltei.test')->assertSee('cititor@gazeta-deltei.test')->assertSee('gazeta-deltei-demo')
        ->assertSee('Intră ca proprietar')->assertSee('Intră ca cititor');
    $this->get(route('login'))->assertOk()->assertSee('proprietar@gazeta-deltei.test');

    $this->actingAs(adminUser())->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Deschide administrarea')->assertSee('cititor@gazeta-deltei.test');
});

it('signs in as the owner in one click, without two-factor', function (): void {
    $accounts = demoInstall();

    $this->post(route('demo.sign-in', ['role' => 'owner']))->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($accounts->owner(), 'web');
    $this->get(route('admin.dashboard'))->assertOk();
});

it('signs in as the reader in one click', function (): void {
    $accounts = demoInstall();

    $this->post(route('demo.sign-in', ['role' => 'reader']))->assertRedirect();
    $this->assertAuthenticatedAs($accounts->reader(), 'reader');
});

it('lets the owner sign in with the printed password too', function (): void {
    demoInstall();

    $this->post(route('login.store'), ['email' => 'proprietar@gazeta-deltei.test', 'password' => 'gazeta-deltei-demo'])->assertRedirect();
    $this->assertAuthenticated('web');
});

it('refuses the writes that would lock the next visitor out', function (): void {
    $accounts = demoInstall();
    $owner = $accounts->owner();

    $this->actingAs($owner)->from(route('admin.security'))
        ->put(route('user-password.update'), ['current_password' => 'gazeta-deltei-demo', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])
        ->assertRedirect(route('admin.security'))->assertSessionHas('status', 'demo-locked');
    $this->post(route('two-factor.enable'))->assertSessionHas('status', 'demo-locked');
    $this->put(route('admin.settings.readers.update'), ['accounts' => '0'])->assertSessionHas('status', 'demo-locked');
    $this->post(route('admin.settings.scheduler.pause'))->assertSessionHas('status', 'demo-locked');

    $owner->refresh();
    expect(Hash::check('gazeta-deltei-demo', $owner->password))->toBeTrue()
        ->and($owner->two_factor_secret)->toBeNull();

    $this->actingAs($accounts->reader(), 'reader')
        ->put(route('readers.password.save.ro'), ['current_password' => 'gazeta-deltei-demo', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])
        ->assertSessionHas('reader_status', __('demo.locked'));
    expect(Hash::check('gazeta-deltei-demo', (string) Reader::query()->where('email', 'cititor@gazeta-deltei.test')->value('password')))->toBeTrue();
});

it('leaves the same writes alone on every other install', function (): void {
    $owner = adminUser();

    $this->actingAs($owner)->from(route('admin.security'))
        ->put(route('user-password.update'), ['current_password' => 'a-long-staff-password', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])
        ->assertSessionHasNoErrors()->assertSessionMissing('status', 'demo-locked');
    expect(Hash::check('another-long-password', User::query()->findOrFail($owner->id)->password))->toBeTrue();
});

it('puts the accounts back as configured when the demo is built again', function (): void {
    $accounts = demoInstall();
    $accounts->owner()?->forceFill(['password' => 'something-else-entirely'])->save();

    $ids = $accounts->ensure();

    expect(User::query()->where('email', 'proprietar@gazeta-deltei.test')->count())->toBe(1)
        ->and($ids['owner'])->toBe($accounts->owner()?->id)
        ->and(Hash::check('gazeta-deltei-demo', (string) $accounts->owner()?->password))->toBeTrue()
        ->and($accounts->owner()?->hasRole('owner'))->toBeTrue();
});
