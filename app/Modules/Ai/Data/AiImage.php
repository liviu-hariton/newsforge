<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

/** A picture sent along with a request (for alt text): its bytes and type, read from the newsroom's own storage. */
final readonly class AiImage
{
    public function __construct(public string $bytes, public string $mime) {}
}
