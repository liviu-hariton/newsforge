<?php

declare(strict_types=1);

namespace App\Modules\Membership\Engine;

use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\MembershipView;
use App\Modules\Membership\Data\PlanOffer;
use App\Modules\Membership\Http\Controllers\JoinController;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Support\MembershipPages;
use App\Support\MoneyFormat;
use Brick\Money\Money;

final readonly class DatabaseMemberships implements Memberships
{
    public function __construct(private MembershipPages $pages) {}

    public function activeFor(int $readerId): ?MembershipView
    {
        $membership = Membership::query()->with('plan')->where('reader_id', $readerId)
            ->whereIn('status', [MembershipStatus::Active, MembershipStatus::PastDue])
            ->latest('started_at')->first();

        return $membership instanceof Membership ? self::view($membership) : null;
    }

    public function offers(string $locale): array
    {
        $currency = config()->string('newsforge.currency');

        return array_values(JoinController::onSale($currency)->map(static fn (Plan $plan): PlanOffer => new PlanOffer(
            id: $plan->id,
            name: $plan->nameIn($locale),
            price: MoneyFormat::format($plan->price($currency) ?? Money::zero($currency), $locale),
            every: $plan->interval->every($plan->interval_count, $locale),
            benefits: $plan->benefitLines($locale),
            featured: $plan->is_featured,
        ))->all());
    }

    public function joinUrl(string $locale): string
    {
        return $this->pages->url('plans', $locale);
    }

    public function running(): int
    {
        return Membership::query()->whereIn('status', [MembershipStatus::Active, MembershipStatus::PastDue, MembershipStatus::Paused])->count();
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
