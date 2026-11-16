<?php

declare(strict_types=1);

namespace App\Modules\Media\Data;

/** One format of an image crop: a srcset across its widths. */
final readonly class ImageSource
{
    public function __construct(
        public string $type,
        public string $srcset,
    ) {}
}
