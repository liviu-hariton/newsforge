<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Data;

final readonly class SendResult
{
    public function __construct(
        public bool $sent,
        public ?string $providerId = null,
        public ?string $error = null,
    ) {}
}
