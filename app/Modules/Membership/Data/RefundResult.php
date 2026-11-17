<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/**
 * What happened when a refund was asked for. Distinct on purpose, so the
 * admin never implies money moved when it did not: executed (the provider
 * took it), unsupported (no refund API: refund from the provider's panel),
 * failed (attempted and refused).
 */
final readonly class RefundResult
{
    private function __construct(
        public bool $executed,
        public bool $supported,
        public ?string $reference = null,
        public ?string $failureReason = null,
    ) {}

    public static function executed(?string $reference = null): self
    {
        return new self(true, true, $reference);
    }

    public static function unsupported(): self
    {
        return new self(false, false);
    }

    public static function failed(string $reason): self
    {
        return new self(false, true, failureReason: $reason);
    }
}
