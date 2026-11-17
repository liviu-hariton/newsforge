<?php

declare(strict_types=1);

namespace App\Modules\Tips\Actions;

use App\Modules\Tips\Models\Tip;
use Illuminate\Contracts\Filesystem\Factory;

/** Deletes a tip and its files for good. */
final readonly class DeleteTip
{
    public function __construct(private Factory $storage) {}

    public function handle(Tip $tip): void
    {
        $disk = $this->storage->disk(config()->string('newsforge.storage.private_disk', 'local'));

        foreach ($tip->files()->get() as $file) {
            $disk->delete($file->path);
        }

        $tip->delete();
    }
}
