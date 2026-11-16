<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Where media files go, as Settings → Storage decides: the public disk for
 * published images, the private one for embargoed media, tips and invoices.
 */
interface MediaDisks
{
    public function publicDisk(): string;

    public function privateDisk(): string;

    /** Moves a media item and its sizes to another disk, verified; returns files copied. */
    public function move(Media $media, string $toDisk): int;
}
