<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Platform\Data\DailySeries;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use App\Support\Text;
use Illuminate\Support\Facades\DB;

/**
 * The newsroom's own counters on the dashboard (cookieless, per story and
 * day): page views today against the last days, and today's most read.
 */
final readonly class AnalyticsDashboard
{
    public function __construct(private Articles $articles) {}

    public function views(User $user): ?DashboardTile
    {
        if (! $user->can(Permission::AnalyticsView->value)) {
            return null;
        }

        $series = DailySeries::fill(DB::table('page_views')->selectRaw('day::text as day, sum(views) as total')
            ->where('day', '>=', DailySeries::since()->toDateString())->groupBy('day')->get());
        $today = $series[count($series) - 1];
        $yesterday = $series[count($series) - 2] ?? 0;

        return new DashboardTile(
            Text::t('analytics.dashboard.views'),
            number_format($today),
            Text::t('analytics.dashboard.yesterday', ['count' => number_format($yesterday)]),
            DashboardTile::NEUTRAL,
            $series,
            Text::t('analytics.dashboard.last_days', ['days' => DailySeries::DAYS]),
            route('admin.analytics.index'),
        );
    }

    public function mostRead(User $user): ?DashboardPanel
    {
        if (! $user->can(Permission::AnalyticsView->value)) {
            return null;
        }

        $views = DB::table('page_views')->where('day', DailySeries::today()->toDateString())
            ->groupBy('article_id')->selectRaw('article_id, sum(views) as total')->orderByDesc('total')->limit(10)
            ->pluck('total', 'article_id')->map(static fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)->all();

        // Live stories only: one taken down since this morning drops out.
        $stories = array_slice(array_filter(
            $this->articles->many(array_values(array_map(intval(...), array_keys($views)))),
            static fn (ArticleSummary $story): bool => ($views[$story->id] ?? 0) > 0,
        ), 0, 5);

        if ($stories === []) {
            return null;
        }

        return new DashboardPanel(
            Text::t('analytics.dashboard.most_read'),
            'analytics.dashboard.most-read',
            ['stories' => array_values($stories), 'views' => $views],
            DashboardPanel::SIDE,
            route('admin.analytics.index'),
            Text::t('analytics.dashboard.reports'),
        );
    }
}
