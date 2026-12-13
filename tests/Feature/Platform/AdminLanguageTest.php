<?php

declare(strict_types=1);

use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use App\Modules\Platform\Notifications\StaffAlert;
use Illuminate\Support\Facades\Notification;

it('shows the admin in the newsroom’s language until the person chooses another', function (): void {
    $user = adminUser();
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

    $this->get(route('admin.security'))->assertOk()
        ->assertSee('<html lang="ro"', false)->assertSee('Cont și securitate')
        ->assertSee('Limba redacției (Română)');

    $user->forceFill(['locale' => 'en'])->save();

    $this->get(route('admin.security'))->assertOk()
        ->assertSee('<html lang="en"', false)->assertSee('Account and security')->assertDontSee('Cont și securitate');
});

it('saves the admin language with the account details', function (): void {
    $user = adminUser();
    $this->actingAs($user);
    $details = ['name' => $user->name, 'email' => $user->email];

    $this->put(route('user-profile-information.update'), [...$details, 'locale' => 'en'])->assertSessionHasNoErrors();
    expect($user->refresh()->locale)->toBe('en')->and($user->preferredLocale())->toBe('en');

    $this->put(route('user-profile-information.update'), [...$details, 'locale' => 'de'])->assertSessionHasErrorsIn('updateProfileInformation', 'locale');
    expect($user->refresh()->locale)->toBe('en');

    $this->put(route('user-profile-information.update'), [...$details, 'locale' => ''])->assertSessionHasNoErrors();
    expect($user->refresh()->locale)->toBeNull()->and($user->preferredLocale())->toBe('ro');
});

it('falls back to the newsroom’s language when the chosen one is no longer shipped', function (): void {
    $user = adminUser();
    $user->forceFill(['locale' => 'de'])->save();

    expect($user->preferredLocale())->toBe('ro');
});

it('leaves public pages in their edition’s language', function (): void {
    $user = adminUser();
    $user->forceFill(['locale' => 'en'])->save();

    $this->actingAs($user)->get(route('admin.security'));
    expect(app()->getLocale())->toBe('en');

    app()->setLocale('ro');
    $this->actingAs($user)->get('/cautare')->assertSee('<html lang="ro"', false);
});

it('writes each staff alert in its reader’s language', function (): void {
    Notification::fake();
    $romanian = adminUser();
    $english = adminUser();
    $english->forceFill(['locale' => 'en'])->save();

    resolve(StaffNotifier::class)->notify([$romanian->id, $english->id], AlertType::Assigned, 'Podul de la Tulcea', static fn (): string => (string) __('platform.security.language'), '/admin');

    Notification::assertSentTo($romanian, StaffAlert::class, static fn (StaffAlert $alert): bool => $alert->title === 'Podul de la Tulcea' && $alert->body === 'Limba administrării');
    Notification::assertSentTo($english, StaffAlert::class, static fn (StaffAlert $alert): bool => $alert->body === 'Admin language');
    expect($romanian->preferredLocale())->toBe('ro');
});
