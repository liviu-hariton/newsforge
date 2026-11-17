<?php

declare(strict_types=1);

namespace App\Modules\Live\Data;

use Carbon\CarbonImmutable;

final readonly class LivePostData
{
    public function __construct(
        public int $id,
        public ?string $headline,
        public string $body,
        public ?PostFlag $flag,
        public bool $isKey,
        public bool $isPinned,
        public string $author,
        public CarbonImmutable $publishedAt,
        public ?CarbonImmutable $editedAt,
    ) {}

    /** @return list<string> the body's paragraphs */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R{2,}|\R/u', $this->body) ?: []), static fn (string $p): bool => $p !== ''));
    }
}
