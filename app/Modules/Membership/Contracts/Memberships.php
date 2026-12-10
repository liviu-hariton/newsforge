<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Data\PlanOffer;

/** Whether a reader is a member now, for access, badges and ad-free pages. */
interface Memberships
{
    /** The membership that gives the reader access now, if any. */
    public function activeFor(int $readerId): ?MembershipView;

    /**
     * The plans on sale, in a language and the newsroom's currency (for the paywall).
     *
     * @return list<PlanOffer>
     */
    public function offers(string $locale): array;

    /** The membership page in an edition (it also takes the plan choice, by POST). */
    public function joinUrl(string $locale): string;

    /** Memberships still running or able to run again (active, past due, paused): readers who need to sign in. */
    public function running(): int;
}
