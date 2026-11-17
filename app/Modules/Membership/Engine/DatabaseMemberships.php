<?php

declare(strict_types=1);

namespace App\Modules\Membership\Engine;

use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Models\Membership;

final class DatabaseMemberships implements Memberships
{
    /** @var array<int, MembershipView|null> per request: a page asks more than once */
    private array $seen = [];

    public function activeFor(int $readerId): ?MembershipView
    {
        if (array_key_exists($readerId, $this->seen)) {
            return $this->seen[$readerId];
        }

        $membership = Membership::query()->with('plan')->where('reader_id', $readerId)
            ->whereIn('status', [MembershipStatus::Active, MembershipStatus::PastDue])
            ->latest('started_at')->first();

        return $this->seen[$readerId] = $membership instanceof Membership ? self::view($membership) : null;
    }

    public static function view(Membership $membership): MembershipView
    {
        return new MembershipView(
            id: $membership->id,
            number: (string) $membership->number,
            readerId: $membership->reader_id,
            planId: $membership->plan_id,
            planName: $membership->plan->nameIn($membership->locale),
            status: $membership->status,
            amount: $membership->money(),
            interval: $membership->interval,
            intervalCount: $membership->interval_count,
            adFree: $membership->plan->ad_free,
            startedAt: $membership->started_at,
            currentPeriodEnd: $membership->current_period_end,
            cancelAtPeriodEnd: $membership->cancel_at_period_end,
            autoRenew: $membership->auto_renew,
        );
    }
}
