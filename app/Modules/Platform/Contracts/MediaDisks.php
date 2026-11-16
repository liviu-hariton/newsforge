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

    /** The disk new sizes of a media item go to: private while it is embargoed. */
    public function conversionsDisk(bool $embargoed): string;

    /**
     * Marks a media item embargoed or not and moves its files where they now
     * belong (originals always private; sizes public unless embargoed).
     */
    public function place(Media $media, bool $embargoed): void;
}
