<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Storage;

use App\Modules\Platform\Jobs\MoveMedia;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Puts one move job per media item that is not on the target disk yet. */
final readonly class QueueMediaMoves
{
    /** @return Builder<Media> */
    public static function pending(string $toDisk): Builder
    {
        return Media::query()->where(static function (Builder $query) use ($toDisk): void {
            $query->where('disk', '!=', $toDisk)->orWhere('conversions_disk', '!=', $toDisk);
        });
    }

    /** @return int the number of jobs queued */
    public function handle(string $toDisk, bool $keepSource = false): int
    {
        $queued = 0;

        foreach (self::pending($toDisk)->select('id')->lazyById(500) as $media) {
            dispatch(new MoveMedia($media->id, $toDisk, $keepSource));
            $queued++;
        }

        return $queued;
    }
}
