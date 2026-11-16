<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Where a media item's files belong. Originals always stay on the private
 * disk: they keep the camera's EXIF and GPS data, which can reveal where a
 * photographer or a source was. Only the sizes, re-encoded without metadata,
 * are public, and those too stay private while the item is embargoed
 * (custom property "embargoed").
 */
final class MediaPlacement
{
    public const string EMBARGOED = 'embargoed';

    public static function embargoed(Media $media): bool
    {
        return $media->getCustomProperty(self::EMBARGOED) === true;
    }

    /** @return array{0: string, 1: string} original disk, conversions disk */
    public static function targets(Media $media, StorageDriver $driver): array
    {
        return [$driver->privateDisk(), self::embargoed($media) ? $driver->privateDisk() : $driver->publicDisk()];
    }

    /**
     * Items whose files are not where they belong yet.
     *
     * @return Builder<Media>
     */
    public static function misplaced(StorageDriver $driver): Builder
    {
        $embargoed = "COALESCE((custom_properties->>'".self::EMBARGOED."')::boolean, false)";

        return Media::query()->where(static function (Builder $query) use ($driver, $embargoed): void {
            $query->where('disk', '!=', $driver->privateDisk())
                ->orWhere(static fn (Builder $q): Builder => $q->whereRaw($embargoed)->where('conversions_disk', '!=', $driver->privateDisk()))
                ->orWhere(static fn (Builder $q): Builder => $q->whereRaw('NOT '.$embargoed)->where('conversions_disk', '!=', $driver->publicDisk()));
        });
    }
}
