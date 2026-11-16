<?php

declare(strict_types=1);

namespace App\Modules\Platform\Preflight;

final readonly class Check
{
    public function __construct(
        public CheckLevel $level,
        public string $label,
        public bool $ok,
        public string $hint,
    ) {}

    public static function fail(string $label, bool $ok, string $hint): self
    {
        return new self(CheckLevel::Fail, $label, $ok, $hint);
    }

    public static function warn(string $label, bool $ok, string $hint): self
    {
        return new self(CheckLevel::Warn, $label, $ok, $hint);
    }
}
