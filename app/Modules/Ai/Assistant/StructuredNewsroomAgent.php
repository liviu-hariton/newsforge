<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant;

use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/** NewsroomAgent for answers that must fit a schema (the feature validates them before anything uses them). */
final class StructuredNewsroomAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /** @param Closure(JsonSchema): array<string, mixed> $schema */
    public function __construct(private readonly string $instructions, private readonly Closure $schema) {}

    public function instructions(): string
    {
        return $this->instructions;
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return ($this->schema)($schema);
    }
}
