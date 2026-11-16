<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * One setting a driver needs, declared once: it drives the form, the
 * validation and the keep-on-blank rule for secrets. Types: text, textarea,
 * secret (never shown back, kept when left blank), number, switch.
 */
final readonly class CredentialField
{
    public const string TEXT = 'text';

    public const string SECRET = 'secret';

    public const string NUMBER = 'number';

    public const string SWITCH = 'switch';

    /** Several lines, such as a PEM key. */
    public const string TEXTAREA = 'textarea';

    public function __construct(
        public string $key,
        /** Translation key of the label. */
        public string $label,
        public string $type = self::TEXT,
        public bool $required = true,
        public ?string $help = null,
    ) {}

    public static function text(string $key, string $label, bool $required = true, ?string $help = null): self
    {
        return new self($key, $label, self::TEXT, $required, $help);
    }

    public static function secret(string $key, string $label, bool $required = true, ?string $help = null): self
    {
        return new self($key, $label, self::SECRET, $required, $help);
    }

    public static function textarea(string $key, string $label, bool $required = false, ?string $help = null): self
    {
        return new self($key, $label, self::TEXTAREA, $required, $help);
    }

    public static function number(string $key, string $label, bool $required = false, ?string $help = null): self
    {
        return new self($key, $label, self::NUMBER, $required, $help);
    }

    public static function switch(string $key, string $label, ?string $help = null): self
    {
        return new self($key, $label, self::SWITCH, false, $help);
    }
}
