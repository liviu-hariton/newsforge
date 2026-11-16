<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Storage;

use App\Modules\Platform\Jobs\MoveMedia;
use App\Modules\Platform\Storage\MediaPlacement;
use App\Modules\Platform\Storage\StorageDriver;

/** Puts one move job per media item whose files are not where they belong yet. */
final readonly class QueueMediaMoves
{
    /** @return int the number of jobs queued */
    public function handle(StorageDriver $driver, bool $keepSource = false): int
    {
        $queued = 0;

        foreach (MediaPlacement::misplaced($driver)->select('id')->lazyById(500) as $media) {
            dispatch(new MoveMedia($media->id, $driver->value, $keepSource));
            $queued++;
        }

        return $queued;
    }
}
