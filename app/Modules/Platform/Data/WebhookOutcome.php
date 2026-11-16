<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** What came of a webhook: acted on (or already handled), or ignored and why (a bad signature, an unknown reference). */
final readonly class WebhookOutcome
{
    public function __construct(
        public bool $accepted,
        public ?string $reference = null,
        public ?string $message = null,
    ) {}

    public static function accepted(?string $reference = null, ?string $message = null): self
    {
        return new self(true, $reference, $message);
    }

    public static function rejected(string $message, ?string $reference = null): self
    {
        return new self(false, $reference, $message);
    }
}
