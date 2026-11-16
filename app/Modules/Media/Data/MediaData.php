<?php

declare(strict_types=1);

namespace App\Modules\Media\Data;

/**
 * An image as other modules see it, ready for a <picture>: per ratio, the
 * AVIF and WebP srcsets and a fallback, plus the newsroom's metadata in the
 * requested edition. Originals are never public (they keep EXIF and GPS);
 * a private (embargoed) image has no public URLs at all.
 */
final readonly class MediaData
{
    /**
     * @param  array<string, list<ImageSource>>  $sources  ratio => sources
     * @param  array<string, string>  $fallbacks  ratio => URL of the middle WebP width
     */
    public function __construct(
        public int $id,
        public ?string $alt,
        public ?string $caption,
        public ?string $credit,
        public ?string $copyright,
        public ?int $width,
        public ?int $height,
        public bool $isPrivate,
        public bool $isAiGenerated,
        public array $sources,
        public array $fallbacks,
        public ?string $thumbUrl,
    ) {}

    /** Whether the crop's files exist (sizes are made in the background). */
    public function has(string $ratio): bool
    {
        return isset($this->fallbacks[$ratio]);
    }
}
