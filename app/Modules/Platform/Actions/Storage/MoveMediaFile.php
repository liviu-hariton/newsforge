<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Storage;

use App\Modules\Platform\Storage\MediaPlacement;
use App\Modules\Platform\Storage\StorageDriver;
use Illuminate\Filesystem\FilesystemManager;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Moves one media item to where it belongs on a storage driver: the original
 * to the private disk, the sizes and responsive images to the public one (or
 * the private one while embargoed; see MediaPlacement). Every file is copied
 * and its size checked before the record points at the new disk, so the site
 * keeps serving it during the move; the old copies go only after that.
 * Moving an item twice does nothing.
 */
final readonly class MoveMediaFile
{
    public function __construct(private FilesystemManager $filesystem) {}

    /** @return int the number of files copied */
    public function handle(Media $media, StorageDriver $driver, bool $keepSource = false): int
    {
        [$toOriginals, $toConversions] = MediaPlacement::targets($media, $driver);
        $fromDisk = $media->disk;
        $fromConversions = $media->conversions_disk ?? $fromDisk;

        if ($fromDisk === $toOriginals && $fromConversions === $toConversions) {
            return 0;
        }

        $paths = PathGeneratorFactory::create($media);
        // [from disk, directory, to disk]; the original directory holds the
        // conversions folder too, so only its top-level files are the original.
        $moves = [
            [$fromDisk, $paths->getPath($media), $toOriginals, false],
            [$fromConversions, $paths->getPathForConversions($media), $toConversions, true],
            [$fromConversions, $paths->getPathForResponsiveImages($media), $toConversions, true],
        ];

        $copied = [];

        foreach ($moves as [$disk, $directory, $toDisk, $recursive]) {
            if ($disk === $toDisk) {
                continue;
            }

            $from = $this->filesystem->disk($disk);
            $target = $this->filesystem->disk($toDisk);
            $files = $recursive ? $from->allFiles($directory) : $from->files($directory);

            foreach ($files as $file) {
                if (isset($copied[$disk.'|'.$file])) {
                    continue;
                }

                $stream = $from->readStream($file) ?? throw new RuntimeException(sprintf('Cannot read %s on the %s disk.', $file, $disk));
                $target->writeStream($file, $stream);

                if (is_resource($stream)) {
                    fclose($stream);
                }

                if ($target->size($file) !== $from->size($file)) {
                    throw new RuntimeException(sprintf('%s did not arrive whole on the %s disk.', $file, $toDisk));
                }

                $copied[$disk.'|'.$file] = [$disk, $file];
            }
        }

        $media->forceFill(['disk' => $toOriginals, 'conversions_disk' => $toConversions])->save();

        if (! $keepSource) {
            foreach ($copied as [$disk, $file]) {
                $this->filesystem->disk($disk)->delete($file);
            }
        }

        return count($copied);
    }
}
