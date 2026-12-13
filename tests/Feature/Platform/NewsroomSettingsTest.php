<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function twoEditions(): void
{
    $editions = resolve(EditionSettings::class);
    $editions->default_locale = 'ro';
    $editions->locales = ['ro', 'en'];
    $editions->save();
}

it('saves the newsroom’s name, tagline per edition and publisher details', function (): void {
    twoEditions();

    $this->actingAs(adminUser())->get(route('admin.settings.newsroom.edit'))->assertOk()
        ->assertSee('name="tagline[ro]"', false)->assertSee('name="tagline[en]"', false);

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), [
        'name' => '  Gazeta Deltei ',
        'tagline' => ['ro' => 'Știri din Deltă', 'en' => ''],
        'legal_name' => 'Gazeta Deltei Media SRL',
        'email' => 'redactia@gazeta.test',
        'founding_year' => '2019',
        'profiles' => "https://example.org/gazeta\nnot a link\nhttp://plain.example",
        'show_powered_by' => '0',
    ])->assertRedirect(route('admin.settings.newsroom.edit'))->assertSessionHasNoErrors();

    $settings = resolve(NewsroomSettings::class)->refresh();

    expect($settings->name)->toBe('Gazeta Deltei')
        ->and($settings->tagline)->toBe(['ro' => 'Știri din Deltă'])
        ->and($settings->legal_name)->toBe('Gazeta Deltei Media SRL')
        ->and($settings->founding_year)->toBe(2019)
        ->and($settings->profiles)->toBe(['https://example.org/gazeta'])
        ->and($settings->show_powered_by)->toBeFalse();
});

it('gives each edition its own tagline, the main edition’s standing in for an empty one', function (): void {
    twoEditions();
    $settings = resolve(NewsroomSettings::class);
    $settings->tagline = ['ro' => 'Știri din Deltă', 'en' => 'News from the Delta'];
    $settings->save();

    $newsroom = resolve(Newsroom::class);

    expect($newsroom->identity('ro')->tagline)->toBe('Știri din Deltă')
        ->and($newsroom->identity('en')->tagline)->toBe('News from the Delta');

    $settings->tagline = ['ro' => 'Știri din Deltă'];
    $settings->save();

    expect(resolve(Newsroom::class)->identity('en')->tagline)->toBe('Știri din Deltă');
});

it('takes raster logos only, replaces and removes them', function (): void {
    Storage::fake('public');

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), [
        'name' => 'Gazeta Deltei',
        'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    ])->assertSessionHasErrors('logo');

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), [
        'name' => 'Gazeta Deltei',
        'logo' => UploadedFile::fake()->image('logo.png', 400, 80),
    ])->assertSessionHasNoErrors();

    $first = resolve(NewsroomSettings::class)->refresh()->logo_path;
    expect($first)->toStartWith('newsroom/logo-')->toEndWith('.png');
    Storage::disk('public')->assertExists((string) $first);

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), [
        'name' => 'Gazeta Deltei',
        'logo' => UploadedFile::fake()->image('logo.webp', 400, 80),
    ])->assertSessionHasNoErrors();

    $second = resolve(NewsroomSettings::class)->refresh()->logo_path;
    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing((string) $first);

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), ['name' => 'Gazeta Deltei', 'remove_logo' => '1'])->assertSessionHasNoErrors();

    expect(resolve(NewsroomSettings::class)->refresh()->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing((string) $second);
});

it('keeps the screen to people who manage settings', function (): void {
    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.settings.newsroom.edit'))->assertForbidden();
});

it('links the Published with Newsforge credit to newsforge.eu, and drops it when switched off', function (): void {
    $this->get('/corecturi')->assertOk()
        ->assertSee('<p class="nf-site-footer__powered"><a href="https://newsforge.eu/">Publicat cu Newsforge</a></p>', false);

    resolve(NewsroomSettings::class)->fill(['show_powered_by' => false])->save();

    $this->get('/corecturi')->assertOk()->assertDontSee('Publicat cu Newsforge');
});

it('sets the time zone and the e-mail sender, and empty sender fields keep the server’s', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings.newsroom.edit'))->assertOk()
        ->assertSee('name="timezone"', false)->assertSee('name="mail_from_address"', false);

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), [
        'name' => 'Gazeta Deltei',
        'timezone' => 'Mars/Olympus',
        'mail_from_address' => 'not an address',
    ])->assertSessionHasErrors(['timezone', 'mail_from_address']);

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), [
        'name' => 'Gazeta Deltei',
        'timezone' => 'Europe/Chisinau',
        'mail_from_address' => 'redactia@gazeta.test',
        'mail_from_name' => 'Gazeta Deltei',
    ])->assertSessionHasNoErrors();

    $settings = resolve(NewsroomSettings::class)->refresh();
    expect($settings->timezone)->toBe('Europe/Chisinau')
        ->and($settings->mail_from_address)->toBe('redactia@gazeta.test')
        ->and(config('app.timezone'))->toBe('Europe/Chisinau')
        ->and(config('mail.from.address'))->toBe('redactia@gazeta.test');

    $this->actingAs(adminUser())->put(route('admin.settings.newsroom.update'), ['name' => 'Gazeta Deltei', 'mail_from_address' => '', 'mail_from_name' => ''])->assertSessionHasNoErrors();

    expect(resolve(NewsroomSettings::class)->refresh()->mail_from_address)->toBeNull()
        ->and(resolve(NewsroomSettings::class)->timezone)->toBe('Europe/Chisinau');
});

it('switches language editions on and off, never the main one', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings'))->assertOk()->assertSee(route('admin.settings.languages.edit'));
    $this->actingAs(adminUser())->get(route('admin.settings.languages.edit'))->assertOk()
        ->assertSee('Ediția principală, la adresa simplă')->assertSee('name="locales[]"', false);

    $this->actingAs(adminUser())->put(route('admin.settings.languages.update'), ['locales' => ['en']])
        ->assertRedirect(route('admin.settings.languages.edit'))->assertSessionHasNoErrors();
    expect(resolve(EditionSettings::class)->refresh()->locales)->toBe(['ro', 'en']);

    $this->actingAs(adminUser())->put(route('admin.settings.languages.update'), ['locales' => ['fr']])->assertSessionHasErrors('locales.0');

    $this->actingAs(adminUser())->put(route('admin.settings.languages.update'), [])->assertSessionHasNoErrors();
    expect(resolve(EditionSettings::class)->refresh()->locales)->toBe(['ro'])
        ->and(resolve(EditionSettings::class)->default_locale)->toBe('ro');

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.settings.languages.edit'))->assertForbidden();
});
