<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

/** A provider's answer before the gate prices and logs it. */
final readonly class ProviderAnswer
{
    /** @param array<array-key, mixed>|null $structured */
    public function __construct(
        public string $text,
        public ?array $structured,
        public int $inputTokens,
        public int $outputTokens,
    ) {}
}
