<?php

declare(strict_types=1);

namespace App\Modules\Media\Actions;

use App\Modules\Media\Contracts\MediaUsages;
use App\Modules\Media\Models\MediaItem;
use Illuminate\Validation\ValidationException;

/** Deletes an image that nothing uses any more, with its file and sizes. */
final readonly class DeleteMedia
{
    public function __construct(private MediaUsages $usages) {}

    public function handle(MediaItem $item): void
    {
        $uses = $this->usages->usedBy($item->id);

        if ($uses !== []) {
            throw ValidationException::withMessages(['media' => trans_choice('media.in_use', count($uses), ['count' => count($uses)])]);
        }

        $item->delete();
    }
}
