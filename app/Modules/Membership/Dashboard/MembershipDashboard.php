<?php

declare(strict_types=1);

namespace App\Modules\Membership\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Platform\Data\DailySeries;
use App\Modules\Platform\Data\DashboardTile;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;

/** Members on the dashboard: who has access now, the week's joins and cancellations, and the last weeks. */
final readonly class MembershipDashboard
{
    private const int WEEKS = 12;

    public function members(User $user): ?DashboardTile
    {
        if (! $user->can(Permission::MembersView->value)) {
            return null;
        }

        $active = Membership::query()->whereIn('status', [MembershipStatus::Active, MembershipStatus::PastDue])->count();
        $weekAgo = DailySeries::today()->subDays(6);
        $joined = Membership::query()->where('started_at', '>=', $weekAgo)->count();
        $cancelled = Membership::query()->where('cancelled_at', '>=', $weekAgo)->count();

        // Members at the end of each of the last weeks: started by then and not cancelled by then.
        $series = [];

        for ($week = self::WEEKS - 1; $week >= 0; $week--) {
            $at = DailySeries::today()->addDay()->subWeeks($week);
            $series[] = Membership::query()->where('started_at', '<', $at)
                ->where(static fn (Builder $query): Builder => $query->whereNull('cancelled_at')->orWhere('cancelled_at', '>=', $at))
                ->count();
        }

        // This week's bar is now, by status, as the figure itself.
        array_pop($series);
        $series[] = $active;

        return new DashboardTile(
            Text::t('membership.dashboard.members'),
            number_format($active),
            Text::t('membership.dashboard.week', ['joined' => $joined, 'cancelled' => $cancelled]),
            $joined >= $cancelled ? DashboardTile::SUCCESS : DashboardTile::WARNING,
            $series,
            Text::t('membership.dashboard.last_weeks', ['weeks' => self::WEEKS]),
            route('admin.membership.members.index'),
        );
    }
}
