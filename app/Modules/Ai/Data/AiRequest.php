<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * One job for a model. `task` is the newsroom's own instruction; `data` is stored text (a story, a comment, wire
 * copy) that the model works on and never obeys. `schema` asks for a structured answer. `demo` is the answer the demo
 * provider gives: the feature's own non-AI proposal, so the demo site shows something sensible without a provider.
 */
final readonly class AiRequest
{
    /**
     * @param  array<string, string>  $data  label => text, sent inside <data> tags
     * @param  (Closure(JsonSchema): array<string, mixed>)|null  $schema
     * @param  (Closure(): (string|array<string, mixed>))|null  $demo
     * @param  list<AiImage>  $images  pictures the model looks at (providers that read images only)
     */
    public function __construct(
        public string $task,
        public array $data = [],
        public string $instructions = '',
        public ?Closure $schema = null,
        public ?Closure $demo = null,
        public array $images = [],
    ) {}
}
