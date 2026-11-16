<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Data;

/**
 * What a public path points at. A path that is no longer current carries the
 * record's current path (a 301), or none when the record is gone (a 410).
 */
final readonly class SlugMatch
{
    public function __construct(
        public string $type,
        public int $id,
        public string $locale,
        public string $path,
        public bool $isCurrent,
        public ?string $currentPath = null,
    ) {}
}
