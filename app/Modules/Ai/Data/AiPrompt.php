<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/** What the gate hands a provider: the system instructions (rules first), the prompt, and the schema if any. */
final readonly class AiPrompt
{
    /**
     * @param  (Closure(JsonSchema): array<string, mixed>)|null  $schema
     * @param  (Closure(): (string|array<string, mixed>))|null  $demo
     * @param  list<AiImage>  $images
     */
    public function __construct(
        public string $instructions,
        public string $prompt,
        public ?Closure $schema = null,
        public ?Closure $demo = null,
        public array $images = [],
    ) {}
}
