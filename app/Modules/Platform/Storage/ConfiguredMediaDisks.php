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

    public function move(Media $media, string $toDisk): int
    {
        return $this->move->handle($media, $toDisk);
    }
}
