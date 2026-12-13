<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Content\Models\Article;
use App\Modules\Distribution\Settings\DistributionSettings;
use App\Modules\Platform\Actions\Install\CreateOwner;
use App\Modules\Platform\Install\BackgroundWork;
use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Jobs\QueueProbe;
use App\Modules\Platform\Runtime\NewsroomRuntime;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\InstallSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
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
    File::delete($this->storage.'/app/installed');
    @rmdir($this->storage.'/app');
    @rmdir($this->storage);
});

function openWizard(): void
{
    test()->post(route('install.token'), ['token' => resolve(InstallState::class)->token()]);
}

function wizardOwner(): User
{
    return resolve(CreateOwner::class)->handle('Ioana Mureșan', 'ioana@redactie.example', 'a-long-owner-password');
}

it('sends every page to the installer until the newsroom is installed', function (): void {
    $this->get('/')->assertRedirect(route('install.welcome'));
    $this->get('/admin/login')->assertRedirect(route('install.welcome'));

    $this->get(route('install.welcome'))->assertOk()->assertSee('Instalează Newsforge')->assertSee('php artisan newsforge:install-token')->assertSee('Pasul 1 din 11');

    expect(resolve(InstallState::class)->tokenPath())->toBeFile()
        ->and(decoct(fileperms(resolve(InstallState::class)->tokenPath()) & 0777))->toBe('600');
});

it('asks for the setup token before any other step', function (): void {
    $this->get(route('install.environment'))->assertRedirect(route('install.welcome'));
    $this->get(route('install.newsroom'))->assertRedirect(route('install.welcome'));

    $this->post(route('install.token'), ['token' => 'not-the-token'])
        ->assertSessionHasErrors(['token' => 'Codul nu se potrivește. Copiază-l din nou de pe server.']);

    $this->post(route('install.token'), ['token' => resolve(InstallState::class)->token()])
        ->assertRedirect(route('install.environment'));

    $this->get(route('install.environment'))->assertOk()->assertSee('Verificarea serverului')->assertSee('PostgreSQL 16 sau mai nou');
});

it('sends a visitor who skips ahead back to the first step missing', function (): void {
    openWizard();

    // The test database is migrated: the newsroom step opens, the steps after the owner do not.
    $this->get(route('install.newsroom'))->assertOk();
    $this->get(route('install.languages'))->assertRedirect(route('install.owner'));
    $this->get(route('install.start'))->assertRedirect(route('install.owner'));
    $this->post(route('install.finish'), ['start' => 'empty'])->assertRedirect(route('install.owner'));

    expect(resolve(InstallState::class)->isInstalled())->toBeFalse();
});

it('walks through every step, then closes for good', function (): void {
    openWizard();

    $this->get(route('install.database'))->assertOk()->assertSee('Baza de date este pregătită.');

    // Newsroom: name, legal entity, main edition, time zone.
    $this->get(route('install.newsroom'))->assertOk()->assertSee('Redacția ta')->assertSee('Europe/Bucharest');
    $this->post(route('install.newsroom.save'), ['name' => '', 'default_locale' => 'fr', 'timezone' => 'Mars/Olympus'])
        ->assertSessionHasErrors(['name', 'default_locale', 'timezone']);
    $this->post(route('install.newsroom.save'), [
        'name' => ' Gazeta de Test ',
        'legal_name' => 'Test Media SRL',
        'default_locale' => 'ro',
        'timezone' => 'Europe/Bucharest',
    ])->assertRedirect(route('install.owner'));

    $newsroom = resolve(NewsroomSettings::class)->refresh();
    expect($newsroom->name)->toBe('Gazeta de Test')
        ->and($newsroom->legal_name)->toBe('Test Media SRL')
        ->and($newsroom->timezone)->toBe('Europe/Bucharest');

    // Owner.
    $this->post(route('install.owner.save'), ['name' => 'Ioana Mureșan', 'email' => 'ioana@redactie.example', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors('password');
    $this->post(route('install.owner.save'), [
        'name' => 'Ioana Mureșan',
        'email' => 'ioana@redactie.example',
        'password' => 'a-long-owner-password',
        'password_confirmation' => 'a-long-owner-password',
    ])->assertRedirect(route('install.languages'));
    $this->get(route('install.owner'))->assertOk()->assertSee('ioana@redactie.example')->assertDontSee('name="password"', false);

    // Languages: the main edition stays on.
    $this->get(route('install.languages'))->assertOk()->assertSee('Ediția principală, la adresa simplă')->assertSee('name="locales[]"', false);
    $this->post(route('install.languages.save'), ['locales' => ['en']])->assertRedirect(route('install.email'));

    $editions = resolve(EditionSettings::class)->refresh();
    expect($editions->default_locale)->toBe('ro')->and($editions->locales)->toBe(['ro', 'en']);

    // E-mail: the sender, and a test message through the configured mailer.
    $this->get(route('install.email'))->assertOk()->assertSee('ioana@redactie.example')->assertSee('mesajele nu ajung la nimeni');
    $this->post(route('install.email.test'), ['from_address' => 'redactia@gazeta.example', 'from_name' => 'Gazeta de Test', 'test_to' => 'ioana@redactie.example'])
        ->assertRedirect(route('install.email'))->assertSessionHas('mail_test.ok', true);
    $this->post(route('install.email.save'), ['from_address' => 'redactia@gazeta.example', 'from_name' => 'Gazeta de Test'])
        ->assertRedirect(route('install.services'));

    expect(resolve(NewsroomSettings::class)->refresh()->mail_from_address)->toBe('redactia@gazeta.example')
        ->and(config('mail.from.address'))->toBe('redactia@gazeta.example');

    // Services: each one tested.
    $this->get(route('install.services'))->assertOk()->assertSee('Redis')->assertSee('Căutare')->assertSee('Stocare')
        ->assertSee('Căutarea în text a PostgreSQL funcționează');

    // AI crawlers: training refused, TDM reserved.
    $this->get(route('install.crawlers'))->assertOk()->assertSee('name="training_bots"', false);
    $this->post(route('install.crawlers.save'), ['search_bots' => '1', 'training_bots' => '0', 'tdm_policy_url' => 'https://gazeta.example/licente'])
        ->assertRedirect(route('install.background'));

    $distribution = resolve(DistributionSettings::class)->refresh();
    expect($distribution->search_bots)->toBeTrue()
        ->and($distribution->training_bots)->toBeFalse()
        ->and($distribution->tdm_policy_url)->toBe('https://gazeta.example/licente');

    // Background work: the tests run the queue in the request.
    $this->get(route('install.background'))->assertOk()->assertSee('schedule:run')->assertSee('QUEUE_CONNECTION este „sync”', false)->assertSee('Continuă fără ele');

    // Start.
    $this->get(route('install.start'))->assertOk()->assertSee('O redacție goală');
    $this->post(route('install.finish'), ['start' => 'empty'])->assertRedirect(route('login'))->assertSessionHas('status');

    expect(User::query()->where('email', 'ioana@redactie.example')->firstOrFail()->hasRole(SystemRole::Owner->value))->toBeTrue()
        ->and(resolve(InstallState::class)->isInstalled())->toBeTrue()
        ->and(resolve(InstallState::class)->tokenPath())->not->toBeFile();

    $this->get(route('install.welcome'))->assertNotFound();
    $this->post(route('install.finish'), [])->assertNotFound();
    $this->get('/admin/login')->assertOk();
});

it('creates one owner only', function (): void {
    openWizard();
    wizardOwner();

    $this->post(route('install.owner.save'), [
        'name' => 'Someone Else',
        'email' => 'else@redactie.example',
        'password' => 'a-long-owner-password',
        'password_confirmation' => 'a-long-owner-password',
    ])->assertRedirect(route('install.languages'));

    expect(User::query()->where('email', 'else@redactie.example')->exists())->toBeFalse();
});

it('shows why a test message did not go out', function (): void {
    openWizard();
    wizardOwner();
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 9, 'mail.mailers.smtp.timeout' => 1]);

    $this->post(route('install.email.test'), ['from_address' => 'redactia@gazeta.example', 'from_name' => 'Gazeta', 'test_to' => 'ioana@redactie.example'])
        ->assertRedirect(route('install.email'))->assertSessionHas('mail_test.ok', false);

    $this->get(route('install.email'))->assertSee('Mesajul de test nu a putut fi trimis');
});

it('starts with the demo newsroom when the owner asks for it', function (): void {
    openWizard();
    wizardOwner();

    $this->post(route('install.finish'), ['start' => 'demo'])->assertRedirect(route('login'));

    expect(Article::query()->count())->toBeGreaterThan(10);
    $this->get('/')->assertOk()->assertSee('Gazeta Deltei');
});

it('proves a queue worker takes jobs', function (): void {
    config(['queue.default' => 'redis']);
    Bus::fake();
    $work = resolve(BackgroundWork::class);

    expect($work->queueState())->toBe('waiting')
        ->and($work->queueState())->toBe('waiting');

    // One probe at a time, however often the page is reloaded.
    Bus::assertDispatchedTimes(QueueProbe::class, 1);

    $token = '';
    Bus::assertDispatched(QueueProbe::class, function (QueueProbe $probe) use (&$token): bool {
        $token = $probe->token;

        return true;
    });

    $work->answered('someone-else');
    expect($work->queueState())->toBe('waiting');

    new QueueProbe($token)->handle($work);
    expect($work->queueState())->toBe('ok');
});

it('applies the newsroom’s time zone and sender over the .env', function (): void {
    $settings = resolve(NewsroomSettings::class);
    $settings->timezone = 'America/New_York';
    $settings->mail_from_address = 'redactia@gazeta.example';
    $settings->mail_from_name = 'Gazeta';
    $settings->save();

    resolve(NewsroomRuntime::class)->configure($settings);

    expect(config('app.timezone'))->toBe('America/New_York')
        ->and(date_default_timezone_get())->toBe('America/New_York')
        ->and(DB::scalar('SHOW TIME ZONE'))->toBe('America/New_York')
        ->and(config('mail.from.address'))->toBe('redactia@gazeta.example')
        ->and(config('mail.from.name'))->toBe('Gazeta');
});

it('keeps the .env when the newsroom set nothing', function (): void {
    $before = DB::scalar('SHOW TIME ZONE');
    $from = config('mail.from.address');

    resolve(NewsroomRuntime::class)->configure(resolve(NewsroomSettings::class));

    expect(config('app.timezone'))->toBe('Europe/Bucharest')
        ->and(DB::scalar('SHOW TIME ZONE'))->toBe($before)
        ->and(config('mail.from.address'))->toBe($from);
});

it('installs from the command line', function (): void {
    putenv('NEWSFORGE_OWNER_PASSWORD=a-long-owner-password');

    try {
        $this->artisan('newsforge:install', [
            '--name' => 'Andrei Popa',
            '--email' => 'andrei@redactie.example',
            '--newsroom' => 'Gazeta de Test',
            '--legal-name' => 'Test Media SRL',
            '--locale' => 'ro',
            '--editions' => 'en',
            '--timezone' => 'Europe/Bucharest',
            '--mail-from' => 'redactia@gazeta.example',
            '--ai-training' => true,
        ])
            ->expectsOutputToContain('schedule:run')
            ->expectsOutputToContain('Newsforge is installed')
            ->assertSuccessful();
    } finally {
        putenv('NEWSFORGE_OWNER_PASSWORD');
    }

    $newsroom = resolve(NewsroomSettings::class)->refresh();

    expect(User::query()->where('email', 'andrei@redactie.example')->firstOrFail()->hasRole(SystemRole::Owner->value))->toBeTrue()
        ->and(resolve(InstallState::class)->isInstalled())->toBeTrue()
        ->and($newsroom->name)->toBe('Gazeta de Test')
        ->and($newsroom->legal_name)->toBe('Test Media SRL')
        ->and($newsroom->timezone)->toBe('Europe/Bucharest')
        ->and($newsroom->mail_from_address)->toBe('redactia@gazeta.example')
        ->and($newsroom->mail_from_name)->toBe('Gazeta de Test')
        ->and(resolve(EditionSettings::class)->refresh()->locales)->toBe(['ro', 'en'])
        ->and(resolve(DistributionSettings::class)->refresh()->training_bots)->toBeTrue();

    $this->artisan('newsforge:install')->expectsOutputToContain('already installed')->assertFailed();
});

it('refuses wrong choices on the command line before touching anything', function (): void {
    $this->artisan('newsforge:install', ['--name' => 'Andrei Popa', '--email' => 'andrei@redactie.example', '--timezone' => 'Mars/Olympus', '--locale' => 'fr'])
        ->expectsOutputToContain('timezone')
        ->assertFailed();

    expect(resolve(InstallState::class)->isInstalled())->toBeFalse()
        ->and(User::query()->where('email', 'andrei@redactie.example')->exists())->toBeFalse();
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
