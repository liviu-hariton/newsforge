<?php

declare(strict_types=1);

namespace App\Modules\Comments\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Platform\Data\DailySeries;
use App\Modules\Platform\Data\DashboardAlert;
use App\Modules\Platform\Data\DashboardTile;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;

/**
 * Comment moderation on the dashboard: what waits for a decision (held
 * comments and open reports), and reports past the newsroom's target
 * (DSA Art. 16 asks for timely decisions).
 */
final readonly class CommentsDashboard
{
    public function moderation(User $user): ?DashboardTile
    {
        if (! $user->can(Permission::CommentsModerate->value)) {
            return null;
        }

        $held = Comment::query()->where('status', 'pending')->count();
        $reports = CommentReport::query()->where('status', 'open')->count();
        $overdue = $this->overdue()->count();
        $series = DailySeries::fill(CommentReport::query()->toBase()
            ->selectRaw('(created_at at time zone ?)::date as day, count(*) as total', [DailySeries::timezone()])
            ->where('created_at', '>=', DailySeries::since())->groupBy('day')->get());

        return new DashboardTile(
            Text::t('comments.dashboard.moderation'),
            number_format($held + $reports),
            match (true) {
                $overdue > 0 => Text::choice('comments.dashboard.overdue', $overdue, ['hours' => self::targetHours()]),
                $held + $reports > 0 => Text::t('comments.dashboard.waiting', ['held' => $held, 'reports' => $reports]),
                default => Text::t('comments.dashboard.clear'),
            },
            match (true) {
                $overdue > 0 => DashboardTile::DANGER,
                $held + $reports > 0 => DashboardTile::NEUTRAL,
                default => DashboardTile::SUCCESS,
            },
            $series,
            Text::t('comments.dashboard.reports_per_day', ['days' => DailySeries::DAYS]),
            $reports > 0 ? route('admin.comments.reports') : route('admin.comments.index'),
        );
    }

    /** @return list<DashboardAlert> */
    public function alerts(User $user): array
    {
        if (! $user->can(Permission::CommentsModerate->value)) {
            return [];
        }

        $overdue = $this->overdue()->count();
        $oldest = $this->overdue()->oldest('created_at')->first()?->created_at;

        if ($overdue === 0 || $oldest === null) {
            return [];
        }

        return [new DashboardAlert(
            DashboardAlert::DANGER,
            Text::choice('comments.dashboard.overdue_alert', $overdue, ['hours' => self::targetHours()]),
            Text::t('comments.dashboard.oldest', ['ago' => $oldest->diffForHumans()]),
            route('admin.comments.reports'),
            Text::t('comments.dashboard.review'),
        )];
    }

    public static function targetHours(): int
    {
        return max(1, config()->integer('newsforge.moderation.report_target_hours', 24));
    }

    /** @return Builder<CommentReport> */
    private function overdue(): Builder
    {
        return CommentReport::query()->where('status', 'open')->where('created_at', '<', now()->subHours(self::targetHours()));
    }
}
