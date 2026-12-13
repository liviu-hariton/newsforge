<?php

declare(strict_types=1);

namespace App\Modules\Platform\Install;

use App\Modules\Platform\Actions\Storage\TestStorageConnection;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Platform\Storage\S3Connection;
use App\Modules\Platform\Storage\StorageDriver;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Redis\Factory as Redis;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Str;
use Throwable;

/** Platform's own service tests for the install wizard: Redis and the storage Settings → Storage chose. */
final readonly class PlatformServices
{
    public function __construct(
        private Redis $redis,
        private FilesystemManager $disks,
        private Application $app,
        private TestStorageConnection $s3Test,
    ) {}

    public function redis(): CheckReport
    {
        $steps = [];

        try {
            $this->redis->connection()->command('ping');
            $steps[] = new CheckStep('redis_ping', CheckStep::PASSED);
        } catch (Throwable $throwable) {
            return new CheckReport([new CheckStep('redis_ping', CheckStep::FAILED, $throwable->getMessage())], 'platform.install.services.steps');
        }

        try {
            $policy = $this->redis->connection()->command('config', ['get', 'maxmemory-policy']);
            $current = is_array($policy) ? end($policy) : null;
            $evicts = is_string($current) && str_starts_with($current, 'allkeys-');
            $steps[] = new CheckStep('redis_policy', $evicts ? CheckStep::WARNING : CheckStep::PASSED, $evicts ? $this->text('platform.install.check.redis_policy_hint') : null);
        } catch (Throwable) {
            // Managed Redis often refuses CONFIG: nothing to learn, nothing wrong.
        }

        return new CheckReport($steps, 'platform.install.services.steps');
    }

    /** The bucket's own test when Settings → Storage uses one; otherwise this server's disks. */
    public function storage(StorageSettings $settings): CheckReport
    {
        $connection = S3Connection::fromSettings($settings);

        if ((StorageDriver::tryFrom($settings->driver) ?? StorageDriver::Local) === StorageDriver::S3 && $connection instanceof S3Connection) {
            return $this->s3Test->handle($connection);
        }

        $steps = [];
        $name = '.newsforge-check-'.Str::lower(Str::random(16)).'.txt';
        $content = 'Newsforge storage check '.Str::random(24);

        foreach (['write' => StorageDriver::Local->publicDisk(), 'private_write' => StorageDriver::Local->privateDisk()] as $step => $diskName) {
            try {
                $disk = $this->disks->disk($diskName);
                $ok = $disk->put($name, $content) && $disk->get($name) === $content;
                $disk->delete($name);
                $steps[] = new CheckStep($step, $ok ? CheckStep::PASSED : CheckStep::FAILED, $ok ? null : $this->text('platform.install.services.not_writable'));
            } catch (Throwable $throwable) {
                $steps[] = new CheckStep($step, CheckStep::FAILED, $throwable->getMessage());
            }
        }

        // Public images are served from public/storage: `php artisan storage:link` makes it.
        $link = $this->app->publicPath('storage');
        $steps[] = is_dir($link)
            ? new CheckStep('public_link', CheckStep::PASSED)
            : new CheckStep('public_link', CheckStep::FAILED, $this->text('platform.install.services.storage_link'));

        return new CheckReport($steps, 'platform.storage.steps');
    }

    private function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : $key;
    }
}
