<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Storage;

use Illuminate\Filesystem\FilesystemManager;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Moves one media item (the original, its sizes and responsive images) to
 * another disk. Every file is copied and its size checked before the record
 * points at the new disk, so the shop keeps serving it during the move; the
 * old copies go only after that. Moving an item twice does nothing.
 */
final readonly class MoveMediaFile
{
    public function __construct(private FilesystemManager $filesystem) {}

    /** @return int the number of files copied */
    public function handle(Media $media, string $toDisk, bool $keepSource = false): int
    {
        $fromDisk = $media->disk;
        $fromConversions = $media->conversions_disk ?? $fromDisk;

        if ($fromDisk === $toDisk && $fromConversions === $toDisk) {
            return 0;
        }

        $paths = PathGeneratorFactory::create($media);
        $sources = array_unique([
            $fromDisk.'|'.$paths->getPath($media),
            $fromConversions.'|'.$paths->getPathForConversions($media),
            $fromConversions.'|'.$paths->getPathForResponsiveImages($media),
        ]);

        $target = $this->filesystem->disk($toDisk);
        $copied = [];

        foreach ($sources as $source) {
            [$disk, $directory] = explode('|', $source, 2);

            if ($disk === $toDisk) {
                continue;
            }

            $from = $this->filesystem->disk($disk);

            foreach ($from->allFiles($directory) as $file) {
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

        $media->forceFill(['disk' => $toDisk, 'conversions_disk' => $toDisk])->save();

        if (! $keepSource) {
            foreach ($copied as [$disk, $file]) {
                $this->filesystem->disk($disk)->delete($file);
            }
        }

        return count($copied);
    }
}
