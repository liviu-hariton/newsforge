<?php

declare(strict_types=1);

namespace Tests;

use App\Modules\Platform\Settings\InstallSettings;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Override;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    private ?string $storage = null;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Each test writes into a storage folder of its own, never the
        // checkout's: an installed test newsroom writes storage/app/installed,
        // which would lock the install wizard of a freshly cloned newsroom.
        $this->storage = sys_get_temp_dir().'/newsforge-test-'.bin2hex(random_bytes(6));

        foreach (['app/private', 'app/public', 'framework/cache', 'logs'] as $directory) {
            mkdir($this->storage.'/'.$directory, 0755, true);
        }

        $this->app->useStoragePath($this->storage);

        // Views render without a built Vite manifest, so the suite runs on a
        // clean checkout (the deploy gate) as well as on a working copy.
        $this->withoutVite();

        // Tests run on an installed newsroom unless a test says otherwise (InstallWizardTest).
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $this->app->make(InstallSettings::class)->fill(['installed_at' => now()->toIso8601String()])->save();
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        if ($this->storage !== null) {
            new Filesystem()->deleteDirectory($this->storage);
        }
    }

    /**
     * Refuses to run anywhere but the test database. phpunit.xml forces its
     * values, and this stops RefreshDatabase before it can wipe a real
     * database should they ever be bypassed (an exported DB_DATABASE did).
     */
    #[Override]
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');
        $connection = $config->get('database.default');
        $database = is_string($connection) ? $config->get(sprintf('database.connections.%s.database', $connection)) : null;

        if (! $app->environment('testing') || ! is_string($database) || ! str_contains($database, 'test')) {
            throw new RuntimeException(sprintf('Tests run only with APP_ENV=testing on a database named *test*; this run has APP_ENV=%s and database "%s".', $app->environment(), is_string($database) ? $database : '?'));
        }

        return $app;
    }
}
