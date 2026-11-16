<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** What a driver is built with: the shop's settings for it (credentials decrypted) and its sandbox switch. */
final readonly class DriverConfig
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public string $key,
        public array $values = [],
        public bool $sandbox = false,
    ) {}

    public function string(string $field, string $default = ''): string
    {
        $value = $this->values[$field] ?? null;

        return is_scalar($value) && (string) $value !== '' ? (string) $value : $default;
    }

    public function number(string $field, float $default = 0.0): float
    {
        $value = $this->values[$field] ?? null;

        return is_numeric($value) ? (float) $value : $default;
    }

    public function bool(string $field): bool
    {
        return filter_var($this->values[$field] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
