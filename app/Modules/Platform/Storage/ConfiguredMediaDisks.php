<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use App\Modules\Platform\Actions\Storage\MoveMediaFile;
use App\Modules\Platform\Contracts\MediaDisks;
use Illuminate\Contracts\Config\Repository as Config;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final readonly class ConfiguredMediaDisks implements MediaDisks
{
    public function __construct(private Config $config, private MoveMediaFile $move) {}

    public function publicDisk(): string
    {
        $disk = $this->config->get('media-library.disk_name');

        return is_string($disk) ? $disk : 'media';
    }

    public function privateDisk(): string
    {
        $disk = $this->config->get('newsforge.storage.private_disk');

        return is_string($disk) ? $disk : 'private';
    }

    public function conversionsDisk(bool $embargoed): string
    {
        return $embargoed ? $this->privateDisk() : $this->publicDisk();
    }

    public function place(Media $media, bool $embargoed): void
    {
        $media->setCustomProperty(MediaPlacement::EMBARGOED, $embargoed)->save();

        // The disks in use: the bucket's only once S3Disks has applied a saved bucket.
        $this->move->handle($media, $this->publicDisk() === S3Disks::MEDIA ? StorageDriver::S3 : StorageDriver::Local);
    }
}
