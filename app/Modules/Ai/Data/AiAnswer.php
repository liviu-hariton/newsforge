<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

/** A model's answer, with what it cost; `structured` when a schema was asked for. */
final readonly class AiAnswer
{
    /** @param array<array-key, mixed>|null $structured */
    public function __construct(
        public string $text,
        public ?array $structured,
        /** The integration's driver key, e.g. "anthropic". */
        public string $provider,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        /** Millionths of the price table's currency; null when the model has no price. */
        public ?int $cost,
        public int $milliseconds,
        /** Answered by the demo provider: nothing left the site. */
        public bool $demo = false,
    ) {}
}
