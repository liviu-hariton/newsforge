<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use Carbon\CarbonImmutable;

/** One field AI helped write (AI Act Art. 50 record), as shown to staff. */
final readonly class AiAssist
{
    public function __construct(
        public string $field,
        public string $feature,
        public string $featureLabel,
        public string $provider,
        public string $model,
        public ?int $reviewerId,
        public ?string $reviewerName,
        public CarbonImmutable $at,
    ) {}

    /** Published without anyone reviewing it: the EU label applies. */
    public function automated(): bool
    {
        return $this->reviewerId === null;
    }
}
