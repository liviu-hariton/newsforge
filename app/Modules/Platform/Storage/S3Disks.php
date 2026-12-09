<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use App\Modules\Platform\Install\InstallState;
use App\Modules\Platform\Settings\StorageSettings;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\FilesystemManager;

/**
 * Turns Settings → Storage into disks at runtime. The bucket's disks exist
 * whenever a bucket is set up, so files already moved there keep working after
 * switching back; the chosen driver decides where new uploads go.
 */
final readonly class S3Disks
{
    public const string MEDIA = 's3-media';

    public const string PRIVATE = 's3-private';

    public const string MEDIA_ROOT = 'media';

    public const string PRIVATE_ROOT = 'private';

    public function __construct(
        private Repository $config,
        private FilesystemManager $filesystem,
        private InstallState $install,
    ) {}

    /** Reads the settings; a fresh shop or an unreadable database keeps the server's disk. */
    public function apply(): void
    {
        if (! $this->install->isInstalled()) {
            return;
        }

        // Settings load lazily: reading them fails, not resolving them, when the table is missing
        // (a database wiped under an install marker), and the server's disk stays.
        rescue(fn () => $this->configure(resolve(StorageSettings::class)), report: false);
    }

    public function configure(StorageSettings $settings): void
    {
        $connection = S3Connection::fromSettings($settings);
        $driver = StorageDriver::tryFrom($settings->driver) ?? StorageDriver::Local;

        if ($connection instanceof S3Connection) {
            $this->config->set('filesystems.disks.'.self::MEDIA, $connection->mediaDisk());
            $this->config->set('filesystems.disks.'.self::PRIVATE, $connection->privateDisk());
        } else {
            $driver = StorageDriver::Local;
        }

        $this->config->set('media-library.disk_name', $driver->publicDisk());
        $this->config->set('newsforge.storage.private_disk', $driver->privateDisk());
        $this->filesystem->forgetDisk([self::MEDIA, self::PRIVATE]);
    }
}
