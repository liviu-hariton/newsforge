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

    /** Opened in full through a member's gift link. */
    public const string GIFT = 'gift';

    public function __construct(
        public bool $full,
        public int $teaserBlocks = 0,
        public ?string $reason = null,
        /** Metered stories: how many the reader opened this month (this one included) and how many are free. */
        public ?int $used = null,
        public ?int $limit = null,
        /** The story counts towards the meter (opened in full under a meter or registration wall). */
        public bool $counts = false,
    ) {}

    public static function full(): self
    {
        return new self(true);
    }

    /** Free stories left this month, under a meter. */
    public function remaining(): ?int
    {
        return $this->used !== null && $this->limit !== null ? max(0, $this->limit - $this->used) : null;
    }
}
