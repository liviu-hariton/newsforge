<?php

declare(strict_types=1);

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Actions\Storage\MoveMediaFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Moves one media item to another disk, from `media:move --queue` or Settings → Storage. */
#[Backoff([30, 120, 600])]
#[Tries(5)]
final class MoveMedia implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $mediaId, public string $toDisk, public bool $keepSource = false) {}

    public function handle(MoveMediaFile $move): void
    {
        $media = Media::query()->find($this->mediaId);

        if ($media instanceof Media) {
            $move->handle($media, $this->toDisk, $this->keepSource);
        }
    }
}
