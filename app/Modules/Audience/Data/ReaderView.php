<?php

declare(strict_types=1);

namespace App\Modules\Audience\Data;

use Carbon\CarbonImmutable;

/** A reader's account as other modules and the theme see it. */
final readonly class ReaderView
{
    public function __construct(
        public int $id,
        public string $email,
        public string $name,
        public string $locale,
        public bool $verified,
        public bool $hasPassword,
        public bool $historyEnabled,
        /** auto (follow the device), light or dark */
        public string $theme,
        public bool $largeText,
        public CarbonImmutable $createdAt,
    ) {}
}
