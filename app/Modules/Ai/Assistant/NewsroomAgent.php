<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;

/** The agent every Newsforge feature speaks through; its instructions are set by the gate for each call. */
final class NewsroomAgent implements Agent
{
    use Promptable;

    public function __construct(private readonly string $instructions) {}

    public function instructions(): string
    {
        return $this->instructions;
    }
}
