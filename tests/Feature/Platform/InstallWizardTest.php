<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Content\Models\Article;
use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Settings\InstallSettings;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    // A fresh newsroom, with its token in a storage folder of its own.
    $this->storage = sys_get_temp_dir().'/newsforge-install-'.uniqid();
    mkdir($this->storage.'/app', 0755, true);
    app()->useStoragePath($this->storage);

    resolve(InstallSettings::class)->fill(['installed_at' => null])->save();
});

afterEach(function (): void {
    File::delete($this->storage.'/app/install-token');
    @rmdir($this->storage.'/app');
    @rmdir($this->storage);
});

it('sends every page to the installer until the newsroom is installed', function (): void {
    $this->get('/')->assertRedirect(route('install.welcome'));
    $this->get('/admin/login')->assertRedirect(route('install.welcome'));

    $this->get(route('install.welcome'))->assertOk()->assertSee('Instalează Newsforge')->assertSee('php artisan newsforge:install-token');

    expect(resolve(InstallState::class)->tokenPath())->toBeFile()
        ->and(decoct(fileperms(resolve(InstallState::class)->tokenPath()) & 0777))->toBe('600');
});

it('asks for the setup token before any other step', function (): void {
    $this->get(route('install.environment'))->assertRedirect(route('install.welcome'));

    $this->post(route('install.token'), ['token' => 'not-the-token'])
        ->assertSessionHasErrors(['token' => 'Codul nu se potrivește. Copiază-l din nou de pe server.']);

    $this->post(route('install.token'), ['token' => resolve(InstallState::class)->token()])
        ->assertRedirect(route('install.environment'));

    $this->get(route('install.environment'))->assertOk()->assertSee('Verificarea serverului')->assertSee('PostgreSQL 16 sau mai nou');
});

it('installs the newsroom and then closes for good', function (): void {
    $this->post(route('install.token'), ['token' => resolve(InstallState::class)->token()]);

    // The test database is migrated already: the database step goes straight on.
    $this->get(route('install.database'))->assertOk()->assertSee('Baza de date este pregătită.');

    $this->post(route('install.finish'), ['name' => 'Ioana Mureșan', 'email' => 'ioana@redactie.example', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors('password');

    $this->post(route('install.finish'), [
        'name' => 'Ioana Mureșan',
        'email' => 'ioana@redactie.example',
        'password' => 'a-long-owner-password',
        'password_confirmation' => 'a-long-owner-password',
    ])->assertRedirect(route('login'))->assertSessionHas('status');

    $owner = User::query()->where('email', 'ioana@redactie.example')->firstOrFail();

    expect($owner->hasRole(SystemRole::Owner->value))->toBeTrue()
        ->and(resolve(InstallState::class)->isInstalled())->toBeTrue()
        ->and(resolve(InstallState::class)->tokenPath())->not->toBeFile();

    $this->get(route('install.welcome'))->assertNotFound();
    $this->post(route('install.finish'), [])->assertNotFound();
    $this->get('/admin/login')->assertOk();
});

it('starts with the demo newsroom when the owner asks for it', function (): void {
    $this->post(route('install.token'), ['token' => resolve(InstallState::class)->token()]);
    $this->get(route('install.owner'))->assertOk()->assertSee('Redacția demonstrativă');

    $this->post(route('install.finish'), [
        'name' => 'Ioana Mureșan',
        'email' => 'ioana@redactie.example',
        'password' => 'a-long-owner-password',
        'password_confirmation' => 'a-long-owner-password',
        'start' => 'demo',
    ])->assertRedirect(route('login'));

    expect(Article::query()->count())->toBeGreaterThan(10);
    $this->get('/')->assertOk()->assertSee('Gazeta Deltei');
});

it('installs from the command line', function (): void {
    putenv('NEWSFORGE_OWNER_PASSWORD=a-long-owner-password');

    try {
        $this->artisan('newsforge:install', ['--name' => 'Andrei Popa', '--email' => 'andrei@redactie.example'])
            ->expectsOutputToContain('Newsforge is installed')
            ->assertSuccessful();
    } finally {
        putenv('NEWSFORGE_OWNER_PASSWORD');
    }

    expect(User::query()->where('email', 'andrei@redactie.example')->firstOrFail()->hasRole(SystemRole::Owner->value))->toBeTrue()
        ->and(resolve(InstallState::class)->isInstalled())->toBeTrue();

    $this->artisan('newsforge:install')->expectsOutputToContain('already installed')->assertFailed();
});

it('shows the token on the command line until the newsroom is installed', function (): void {
    $token = resolve(InstallState::class)->token();

    $this->artisan('newsforge:install-token')->expectsOutputToContain($token)->assertSuccessful();

    resolve(InstallState::class)->markInstalled();

    $this->artisan('newsforge:install-token')->doesntExpectOutputToContain($token)->assertSuccessful();
});

it('reports what the server needs', function (): void {
    $this->artisan('newsforge:check')
        ->expectsOutputToContain('PostgreSQL 16 sau mai nou')
        ->expectsOutputToContain('Extensiile citext, unaccent, pg_trgm și ltree')
        ->assertSuccessful();
});

it('stays installed when the database cannot be read', function (): void {
    resolve(InstallState::class)->markInstalled();

    // The settings say otherwise (or cannot be read): the marker on disk still wins.
    resolve(InstallSettings::class)->fill(['installed_at' => null])->save();

    expect(resolve(InstallState::class)->isInstalled())->toBeTrue();
    $this->get(route('install.welcome'))->assertNotFound();
});

it('restores the marker from the database', function (): void {
    resolve(InstallSettings::class)->fill(['installed_at' => now()->toIso8601String()])->save();

    expect(resolve(InstallState::class)->isInstalled())->toBeTrue()
        ->and(resolve(InstallState::class)->markerPath())->toBeFile();
});

it('keeps the token out of composer output', function (): void {
    $token = resolve(InstallState::class)->token();

    $this->artisan('newsforge:install-token --where')
        ->expectsOutputToContain('php artisan newsforge:install-token')
        ->doesntExpectOutputToContain($token)
        ->assertSuccessful();
});
