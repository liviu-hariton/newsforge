<?php

declare(strict_types=1);

namespace App\Modules\Content\Api;

use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Data\MediaData;

/** A library image as the API shows it: public renditions only, never the original; none for a private one. */
final readonly class ApiImage
{
    public function __construct(private MediaLibrary $media) {}

    /** @return array<string, mixed>|null */
    public function of(?int $id, string $locale): ?array
    {
        $image = $id === null ? null : $this->media->find($id, $locale);

        return $image instanceof MediaData ? self::shape($image) : null;
    }

    /** @return array<string, mixed>|null */
    public static function shape(MediaData $image): ?array
    {
        if ($image->isPrivate) {
            return null;
        }

        return [
            'id' => $image->id,
            'url' => $image->fallbacks['wide'] ?? $image->fallbacks['card'] ?? (array_first($image->fallbacks) ?? null),
            'urls' => $image->fallbacks,
            'width' => $image->width,
            'height' => $image->height,
            'alt' => $image->alt,
            'caption' => $image->caption,
            'credit' => $image->credit,
            'is_ai_generated' => $image->isAiGenerated,
        ];
    }
}
