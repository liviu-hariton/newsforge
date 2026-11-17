<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Data;

use Carbon\CarbonImmutable;

final readonly class BannerData
{
    public function __construct(
        public int $id,
        public BannerKind $kind,
        public string $text,
        public ?string $url,
        public CarbonImmutable $startsAt,
    ) {}
}
