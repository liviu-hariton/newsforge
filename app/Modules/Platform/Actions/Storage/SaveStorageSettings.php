<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Storage;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Settings\StorageSettings;
use App\Modules\Platform\Storage\S3Connection;
use App\Modules\Platform\Storage\S3Disks;
use App\Modules\Platform\Storage\StorageCheckFailed;
use App\Modules\Platform\Storage\StorageDriver;

/**
 * Saves Settings → Storage. A bucket is tested before it is saved, so new
 * uploads never go to a bucket that refuses them; files already uploaded stay
 * where they are until `media:move` moves them.
 */
final readonly class SaveStorageSettings
{
    public function __construct(
        private StorageSettings $settings,
        private TestStorageConnection $test,
        private S3Disks $disks,
    ) {}

    /** @throws StorageCheckFailed */
    public function handle(StorageDriver $driver, ?S3Connection $connection): ?CheckReport
    {
        $report = $connection instanceof S3Connection ? $this->test->handle($connection) : null;

        if ($report instanceof CheckReport && ! $report->passed()) {
            throw new StorageCheckFailed($report);
        }

        $this->settings->driver = $driver->value;

        if ($connection instanceof S3Connection) {
            $this->settings->endpoint = $connection->endpoint;
            $this->settings->region = $connection->region;
            $this->settings->bucket = $connection->bucket;
            $this->settings->private_bucket = $connection->sharesBucket() ? null : $connection->privateBucket;
            $this->settings->key = $connection->key;
            $this->settings->secret = $connection->secret;
            $this->settings->path_style = $connection->pathStyle;
            $this->settings->public_url = rtrim($connection->publicUrl, '/');
            $this->settings->public_acl = $connection->publicAcl;
        }

        $this->settings->save();
        $this->disks->configure($this->settings);

        return $report;
    }
}
