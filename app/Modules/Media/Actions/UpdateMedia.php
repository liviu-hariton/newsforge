<?php

declare(strict_types=1);

namespace App\Modules\Media\Actions;

use App\Modules\Media\Models\MediaItem;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Saves an image's metadata. A new focal point re-cuts every size in the
 * background.
 */
final readonly class UpdateMedia
{
    public function __construct(private FileManipulator $files) {}

    /**
     * @param  array{title?: string|null, alt?: array<string, string|null>, caption?: array<string, string|null>, credit?: string|null, copyright?: string|null, source?: string|null, licence_expires_on?: string|null, focal_x?: float, focal_y?: float, is_ai_generated?: bool, folder_id?: int|null}  $data
     */
    public function handle(MediaItem $item, array $data): MediaItem
    {
        foreach (['alt', 'caption'] as $field) {
            foreach ($data[$field] ?? [] as $locale => $value) {
                is_string($value) && $value !== '' ? $item->setTranslation($field, $locale, $value) : $item->forgetTranslation($field, $locale);
            }
        }

        $item->fill(array_intersect_key($data, array_flip(['title', 'credit', 'copyright', 'source', 'licence_expires_on', 'focal_x', 'focal_y', 'is_ai_generated', 'folder_id'])));
        $recrop = $item->isDirty(['focal_x', 'focal_y']);
        $item->save();

        $file = $item->file();

        if ($recrop && $file instanceof Media) {
            $this->files->createDerivedFiles($file, queueAll: true);
        }

        return $item;
    }
}
