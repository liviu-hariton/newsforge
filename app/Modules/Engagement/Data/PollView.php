<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Data;

use Carbon\CarbonImmutable;

/** A poll as one reader sees it. */
final readonly class PollView
{
    /** @param list<array{id: int, label: string, votes: int, percent: int, mine: bool}> $options */
    public function __construct(
        public int $id,
        public string $question,
        public bool $multiple,
        public ?int $maxChoices,
        public bool $open,
        public bool $voted,
        public bool $showResults,
        public int $voters,
        public ?CarbonImmutable $closesAt,
        public array $options,
    ) {}
}
