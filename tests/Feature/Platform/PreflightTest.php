<?php

declare(strict_types=1);

use App\Modules\Platform\Preflight\Check;
use App\Modules\Platform\Preflight\CheckLevel;
use App\Modules\Platform\Preflight\Preflight;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\File;

function preflightProductionConfig(): void
{
    app()->detectEnvironment(static fn (): string => 'production');

    config([
        'app.debug' => false,
        'newsforge.admin.two_factor_required' => true,
        'app.url' => 'https://redactie.example',
        'session.secure' => true,
        'session.driver' => 'redis',
        'queue.default' => 'redis',
        'cache.default' => 'redis',
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'reverb-key',
        'mail.default' => 'smtp',
        'logging.default' => 'single',
        'logging.channels.single.level' => 'warning',
    ]);
}

/**
 * @return list<string>
 */
function preflightFailingLabels(): array
{
    return array_values(array_map(
        static fn (Check $check): string => $check->label,
        array_filter(resolve(Preflight::class)->run(), static fn (Check $check): bool => ! $check->ok && $check->level === CheckLevel::Fail),
    ));
}

it('refuses a configuration that is not fit for production', function (): void {
    $this->artisan('app:preflight')
        ->expectsOutputToContain('set APP_ENV=production')
        ->assertFailed();
});

it('passes a production configuration', function (): void {
    preflightProductionConfig();

    expect(preflightFailingLabels())->toBe([]);

    $this->artisan('app:preflight')->assertSuccessful();
});

it('treats warnings as failures with --strict', function (): void {
    preflightProductionConfig();

    // The test run never caches its configuration, so that warning stays.
    $this->artisan('app:preflight --strict')->assertFailed();
});

it('names each unsafe setting', function (): void {
    preflightProductionConfig();
    config(['app.debug' => true, 'app.url' => 'http://redactie.example', 'queue.default' => 'sync']);

    expect(preflightFailingLabels())->toBe(['APP_DEBUG is off', 'APP_URL is https', 'Queue is Redis (Horizon)']);
});

it('notices migrations that have not run', function (): void {
    preflightProductionConfig();
    $directory = sys_get_temp_dir().'/newsforge-preflight-'.uniqid();
    mkdir($directory);
    file_put_contents($directory.'/2099_01_01_000000_pending_example.php', '<?php return new class extends Illuminate\Database\Migrations\Migration {};');
    resolve(Migrator::class)->path($directory);

    try {
        expect(preflightFailingLabels())->toBe(['Migrations are up to date']);
    } finally {
        File::delete($directory.'/2099_01_01_000000_pending_example.php');
        rmdir($directory);
    }
});
