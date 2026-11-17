<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/**
 * Whether a reader gets the whole text or a teaser, and why. The teaser is
 * the first blocks of the body; the rest never reaches the reader's browser.
 */
final readonly class AccessDecision
{
    public const string PREMIUM = 'premium';

    public const string METER = 'meter';

    public const string REGISTRATION = 'registration';

    public function __construct(
        public bool $full,
        public int $teaserBlocks = 0,
        public ?string $reason = null,
    ) {}

    public static function full(): self
    {
        return new self(true);
    }
}
