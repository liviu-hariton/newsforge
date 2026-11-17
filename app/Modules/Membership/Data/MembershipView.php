<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

use Brick\Money\Money;
use Carbon\CarbonImmutable;

/** A reader's membership as other modules see it (access, badges, ad-free pages). */
final readonly class MembershipView
{
    public function __construct(
        public int $id,
        public string $number,
        public int $readerId,
        public int $planId,
        public string $planName,
        public MembershipStatus $status,
        public Money $amount,
        public PlanInterval $interval,
        public int $intervalCount,
        public bool $adFree,
        public ?CarbonImmutable $startedAt,
        public ?CarbonImmutable $currentPeriodEnd,
        public bool $cancelAtPeriodEnd,
        public bool $autoRenew,
    ) {}
}
