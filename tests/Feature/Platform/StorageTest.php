<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Platform\Actions\Storage\TestStorageConnection;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Platform\Storage\PublicAddress;
use App\Modules\Platform\Storage\S3Connection;
use App\Modules\Platform\Storage\S3Disks;
use App\Modules\Platform\Storage\StorageErrors;
use Aws\Command;
use Aws\S3\Exception\S3Exception;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/*
| There is no real bucket in the tests: the `s3` driver is swapped for local
| folders named after the bucket and prefix, so every disk-level step runs.
*/
beforeEach(function (): void {
    $this->buckets = storage_path('framework/testing/buckets-'.getmypid());
    (new Filesystem)->deleteDirectory($this->buckets);
    $root = $this->buckets;
    Storage::extend('s3', static fn ($app, array $config) => Storage::createLocalDriver([
        'root' => $root.'/'.$config['bucket'].'/'.$config['root'],
        'url' => $config['url'] ?? null,
        'throw' => true,
    ]));
    Storage::fake('media');
    // Every test host resolves to one public address; the real resolver is tested below.
    app()->instance(PublicAddress::class, new PublicAddress(static fn (): array => ['93.184.216.34']));
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->buckets));

function bucket(array $overrides = []): S3Connection
{
    return new S3Connection(...[
        'endpoint' => 'https://fsn1.your-objectstorage.com',
        'region' => 'fsn1',
        'bucket' => 'newsroom-media',
        'privateBucket' => null,
        'key' => 'TESTKEY',
        'secret' => 'test-secret',
        'pathStyle' => false,
        'publicUrl' => 'https://cdn.newsroom.test',
        'publicAcl' => false,
        ...$overrides,
    ]);
}

/** The public address serves what the media folder holds; anything else is a 404. */
function fakePublicBucket(string $buckets, bool $privateToo = false): void
{
    Http::fake(static function (Request $request) use ($buckets, $privateToo) {
        $path = parse_url($request->url(), PHP_URL_PATH);
        $file = $buckets.'/newsroom-media'.$path;
        $readable = str_starts_with((string) $path, '/media/') || ($privateToo && str_starts_with((string) $path, '/private/'));

        return $readable && is_file($file) ? Http::response((string) file_get_contents($file)) : Http::response('', 404);
    });
}

function saveBucket(array $settings): void
{
    $stored = resolve(StorageSettings::class);
    foreach ($settings as $key => $value) {
        $stored->{$key} = $value;
    }
    $stored->save();
    resolve(S3Disks::class)->configure($stored);
}

it('builds the media and private disks on the bucket', function (): void {
    $media = bucket()->mediaDisk();
    $private = bucket(['privateBucket' => 'magazin-privat'])->privateDisk();

    expect($media)->toMatchArray(['driver' => 's3', 'bucket' => 'newsroom-media', 'root' => 'media', 'url' => 'https://cdn.newsroom.test/media', 'throw' => true])
        ->and($media)->not->toHaveKey('visibility')
        ->and(bucket(['publicAcl' => true])->mediaDisk())->toHaveKey('visibility', 'public')
        ->and($private)->toMatchArray(['bucket' => 'magazin-privat', 'root' => 'private'])
        ->and(bucket()->privateDisk())->toMatchArray(['bucket' => 'newsroom-media', 'root' => 'private']);
});

it('passes a bucket that works, and leaves no test files behind', function (): void {
    fakePublicBucket($this->buckets);

    $report = resolve(TestStorageConnection::class)->handle(bucket());

    expect($report->passed())->toBeTrue()
        ->and(array_map(static fn (CheckStep $step): string => $step->step.':'.$step->result, $report->steps))
        ->toBe(['write:passed', 'read:passed', 'public_url:passed', 'private_write:passed', 'private_closed:passed', 'delete:passed'])
        ->and((new Filesystem)->allFiles($this->buckets))->toBe([]);
});

it('warns when images would not show at the public address, but still lets the bucket be saved', function (): void {
    Http::fake(['*' => Http::response('Forbidden', 403)]);
    $report = resolve(TestStorageConnection::class)->handle(bucket());

    expect($report->passed())->toBeTrue()
        ->and($report->steps[2]->result)->toBe(CheckStep::WARNING)
        ->and($report->steps[2]->detail)->toContain('https://cdn.newsroom.test/media/.newsforge-check-')
        ->and($report->steps[2]->detail)->not->toContain('403');
});

it('refuses a bucket that shows private files to anyone', function (): void {
    fakePublicBucket($this->buckets, privateToo: true);
    $report = resolve(TestStorageConnection::class)->handle(bucket());

    expect($report->passed())->toBeFalse()
        ->and($report->steps[4]->step)->toBe('private_closed')
        ->and($report->steps[4]->detail)->toContain('oricine ar putea citi ponturile și facturile')
        ->and((new Filesystem)->allFiles($this->buckets))->toBe([]);
});

it('never fetches addresses on the server or a private network, and never follows redirects', function (): void {
    $guard = new PublicAddress(static fn (string $host): array => ['intern.magazin.test' => ['10.0.0.5'], 'dublu.magazin.test' => ['93.184.216.34', '127.0.0.1']][$host] ?? ['93.184.216.34']);

    expect($guard->pin('http://127.0.0.1:8108/x'))->toBeNull()
        ->and($guard->pin('http://[::1]/x'))->toBeNull()
        ->and($guard->pin('http://169.254.169.254/latest/meta-data'))->toBeNull()
        ->and($guard->pin('https://intern.magazin.test/x'))->toBeNull()
        ->and($guard->pin('https://dublu.magazin.test/x'))->toBeNull()
        ->and($guard->pin('file:///etc/passwd'))->toBeNull()
        ->and($guard->pin('https://cdn.newsroom.test/media/a.txt'))->toBe(['host' => 'cdn.newsroom.test', 'port' => 443, 'ip' => '93.184.216.34']);

    app()->instance(PublicAddress::class, new PublicAddress(static fn (): array => ['127.0.0.1']));
    Http::fake();
    $report = resolve(TestStorageConnection::class)->handle(bucket());

    Http::assertNothingSent();
    expect($report->passed())->toBeTrue()
        ->and($report->steps[2]->result)->toBe(CheckStep::WARNING);

    app()->instance(PublicAddress::class, new PublicAddress(static fn (): array => ['93.184.216.34']));
    Http::fake(['*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);
    $report = resolve(TestStorageConnection::class)->handle(bucket());

    Http::assertSentCount(2);
    expect($report->steps[2]->result)->toBe(CheckStep::WARNING);
});

it('says in plain words why the bucket refused', function (): void {
    $refused = new S3Exception('Error executing PutObject', new Command('PutObject'), ['code' => 'SignatureDoesNotMatch']);

    expect(StorageErrors::describe(new RuntimeException('Unable to write file', 0, $refused)))->toBe('Secret key-ul nu se potrivește cu access key-ul.')
        ->and(StorageErrors::describe(new S3Exception('x', new Command('PutObject'), ['code' => 'SlowDown', 'message' => 'Reduce your request rate.'])))->toBe('SlowDown Reduce your request rate.');
});

it('asks for the password again and needs the settings permission', function (): void {
    $this->actingAs(adminUser())->get(route('admin.settings.storage.index'))->assertRedirect(route('password.confirm'));

    $this->actingAs(adminUser(SystemRole::Reporter))->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.settings.storage.index'))->assertForbidden();
});

it('saves a bucket only after it passes the test, never shows the keys again, and keeps them when left empty', function (): void {
    fakePublicBucket($this->buckets);
    $admin = adminUser();
    $form = ['driver' => 's3', 'endpoint' => 'https://fsn1.your-objectstorage.com', 'region' => 'fsn1', 'bucket' => 'newsroom-media', 'public_url' => 'https://cdn.newsroom.test/', 'path_style' => '0', 'public_acl' => '0'];

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.settings.storage.update'), $form)
        ->assertSessionHasErrors(['access_key', 'secret_key']);

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.settings.storage.update'), [...$form, 'access_key' => 'AKIAEXAMPLE', 'secret_key' => 'very-secret-value'])
        ->assertRedirect(route('admin.settings.storage.index'))
        ->assertSessionHas('status', 'Setările de stocare au fost salvate.');

    $settings = resolve(StorageSettings::class)->refresh();
    expect($settings->driver)->toBe('s3')
        ->and($settings->key)->toBe('AKIAEXAMPLE')
        ->and($settings->public_url)->toBe('https://cdn.newsroom.test')
        ->and(config('media-library.disk_name'))->toBe(S3Disks::MEDIA)
        ->and(config('newsforge.storage.private_disk'))->toBe(S3Disks::PRIVATE)
        ->and(DB::table('settings')->where('group', 'storage')->where('name', 'secret')->value('payload'))->not->toContain('very-secret-value');

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.settings.storage.index'))
        ->assertOk()
        ->assertSee('Cheile sunt salvate criptat')
        ->assertDontSee('AKIAEXAMPLE')
        ->assertDontSee('very-secret-value');

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('admin.settings.storage.update'), [...$form, 'bucket' => 'alt-bucket'])
        ->assertRedirect(route('admin.settings.storage.index'));

    expect(resolve(StorageSettings::class)->refresh()->secret)->toBe('very-secret-value');
});

it('does not save a bucket that fails the test, and shows why', function (): void {
    Storage::extend('s3', static fn (): never => throw new S3Exception('denied', new Command('PutObject'), ['code' => 'AccessDenied']));
    $admin = adminUser();

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('admin.settings.storage.index'))
        ->post(route('admin.settings.storage.update'), ['driver' => 's3', 'region' => 'auto', 'bucket' => 'newsroom-media', 'public_url' => 'https://cdn.newsroom.test', 'access_key' => 'AKIAEXAMPLE', 'secret_key' => 'very-secret-value'])
        ->assertRedirect(route('admin.settings.storage.index'))
        ->assertSessionHasErrors('storage')
        ->assertSessionMissing('_old_input.secret_key');

    expect(resolve(StorageSettings::class)->refresh()->driver)->toBe('local');

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.settings.storage.index'))
        ->assertSee('Cheile nu au voie să scrie în acest bucket.');
});

it('tests a bucket without saving it', function (): void {
    fakePublicBucket($this->buckets);

    $this->actingAs(adminUser())->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('admin.settings.storage.index'))
        ->post(route('admin.settings.storage.test'), ['driver' => 'local', 'region' => 'fsn1', 'bucket' => 'newsroom-media', 'public_url' => 'https://cdn.newsroom.test', 'access_key' => 'AKIAEXAMPLE', 'secret_key' => 'very-secret-value'])
        ->assertRedirect(route('admin.settings.storage.index'))
        ->assertSessionHas('storage_report');

    expect(resolve(StorageSettings::class)->refresh()->bucket)->toBeNull();
});

it('keeps new uploads on this server until a bucket is set up', function (): void {
    saveBucket(['driver' => 's3']);

    expect(config('media-library.disk_name'))->toBe('media')
        ->and(config('newsforge.storage.private_disk'))->toBe('private');
});

it('moves library images to the bucket: originals to the private bucket, sizes to the public one, and back', function (): void {
    Storage::fake('private');
    $item = resolve(UploadMedia::class)->handle(UploadedFile::fake()->image('faleza.jpg', 900, 600));
    $file = $item->file();
    $original = Storage::disk('private')->allFiles((string) $file?->id);
    $sizes = Storage::disk('media')->allFiles((string) $file?->id);
    expect($original)->toHaveCount(1)->and($sizes)->not->toBeEmpty();

    $this->artisan('media:move', ['--to' => 's3'])->expectsOutputToContain('No bucket is set up yet')->assertFailed();

    saveBucket(['bucket' => 'newsroom-media', 'key' => 'k', 'secret' => 's', 'public_url' => 'https://cdn.newsroom.test', 'driver' => 's3']);
    $this->artisan('media:move', ['--to' => 's3'])->assertSuccessful();

    $file?->refresh();
    expect($file?->disk)->toBe(S3Disks::PRIVATE)
        ->and($file?->conversions_disk)->toBe(S3Disks::MEDIA)
        ->and($file?->getUrl('card-480-webp'))->toStartWith('https://cdn.newsroom.test/media/'.$file?->id.'/conversions/')
        ->and(Storage::disk(S3Disks::MEDIA)->allFiles((string) $file?->id))->toEqualCanonicalizing($sizes)
        ->and(Storage::disk(S3Disks::PRIVATE)->allFiles((string) $file?->id))->toEqualCanonicalizing($original)
        ->and(Storage::disk('media')->allFiles((string) $file?->id))->toBe([]);

    $this->artisan('media:move', ['--to' => 'local', '--keep' => true])->assertSuccessful();

    expect($file?->refresh()->disk)->toBe('private')
        ->and($file?->conversions_disk)->toBe('media')
        ->and(Storage::disk('media')->allFiles((string) $file?->id))->toEqualCanonicalizing($sizes);
});
