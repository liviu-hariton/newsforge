<?php

declare(strict_types=1);

namespace App\Modules\Content\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Platform\Data\DailySeries;
use App\Modules\Platform\Data\DashboardAlert;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;

/**
 * Content on the dashboard: what went out today, what is scheduled, and
 * embargoes about to lift. People who may only edit their own stories see
 * only those.
 */
final readonly class ContentDashboard
{
    public function published(User $user): ?DashboardTile
    {
        if (! $user->can(Permission::ContentCreate->value)) {
            return null;
        }

        $today = DailySeries::today();
        $rows = $this->visible($user)->toBase()
            ->selectRaw('(first_published_at at time zone ?)::date as day, count(*) as total', [DailySeries::timezone()])
            ->where('first_published_at', '>=', DailySeries::since())
            ->groupBy('day')->get();
        $series = DailySeries::fill($rows);
        $later = $this->visible($user)->where('status', ArticleStatus::Scheduled)
            ->where('published_at', '>', now())->where('published_at', '<', $today->addDay())->count();

        return new DashboardTile(
            Text::t('content.dashboard.published'),
            number_format($series[count($series) - 1]),
            $later > 0 ? Text::choice('content.dashboard.later_today', $later) : Text::t('content.dashboard.yesterday', ['count' => $series[count($series) - 2] ?? 0]),
            DashboardTile::NEUTRAL,
            $series,
            Text::t('content.dashboard.last_days', ['days' => DailySeries::DAYS]),
            route('admin.content.articles.index', ['status' => ArticleStatus::Published->value]),
        );
    }

    /**
     * Embargoes that lift in the next 24 hours: the newsroom should know what is about to go out.
     *
     * @return list<DashboardAlert>
     */
    public function alerts(User $user): array
    {
        if (! $user->can(Permission::ContentCreate->value)) {
            return [];
        }

        $timezone = config()->string('app.timezone');

        return array_values($this->visible($user)
            ->where('status', ArticleStatus::Scheduled)->where('is_embargo', true)
            ->where('published_at', '>', now())->where('published_at', '<=', now()->addDay())
            ->oldest('published_at')->limit(3)->get(['id', 'headline', 'published_at'])
            ->map(static fn (Article $article): DashboardAlert => new DashboardAlert(
                DashboardAlert::WARNING,
                Text::t('content.dashboard.embargo_lifts', ['time' => $article->published_at?->timezone($timezone)->format('H:i') ?? '', 'in' => $article->published_at?->diffForHumans(['parts' => 2, 'join' => true]) ?? '']),
                $article->headline,
                route('admin.content.articles.edit', $article),
                Text::t('platform.dashboard.open'),
            ))->values()->all());
    }

    /** The next stories the scheduler publishes. */
    public function scheduled(User $user): ?DashboardPanel
    {
        if (! $user->can(Permission::ContentCreate->value)) {
            return null;
        }

        $stories = $this->visible($user)->where('status', ArticleStatus::Scheduled)->where('published_at', '>', now())
            ->oldest('published_at')->limit(5)->get(['id', 'headline', 'published_at', 'is_embargo']);

        if ($stories->isEmpty()) {
            return null;
        }

        return new DashboardPanel(
            Text::t('content.dashboard.scheduled'),
            'content.dashboard.scheduled',
            ['stories' => $stories->all()],
            DashboardPanel::SIDE,
            route('admin.content.articles.index', ['status' => ArticleStatus::Scheduled->value]),
        );
    }

    /** The person's own stories not yet out: their drafts and what is scheduled, last changed first. */
    public function mine(User $user): ?DashboardPanel
    {
        if (! $user->can(Permission::ContentCreate->value)) {
            return null;
        }

        $stories = $this->own(Article::query(), $user)
            ->whereIn('status', [ArticleStatus::Draft, ArticleStatus::Scheduled])
            ->latest('updated_at')->limit(5)->get(['id', 'headline', 'status', 'published_at', 'updated_at']);

        if ($stories->isEmpty()) {
            return null;
        }

        return new DashboardPanel(
            Text::t('content.dashboard.mine'),
            'content.dashboard.mine',
            ['stories' => $stories->all()],
            DashboardPanel::MAIN,
            route('admin.content.articles.index', ['mine' => 1]),
        );
    }

    /** @return Builder<Article> */
    private function visible(User $user): Builder
    {
        return Article::query()->unless($user->can(Permission::ContentEditAny->value), fn (Builder $query): Builder => $this->own($query, $user));
    }

    /**
     * As the story list: one's own stories, started or bylined.
     *
     * @param  Builder<Article>  $query
     * @return Builder<Article>
     */
    private function own(Builder $query, User $user): Builder
    {
        return $query->where(static fn (Builder $mine): Builder => $mine->where('created_by', $user->id)
            ->orWhereHas('authors', static fn (Builder $author): Builder => $author->where('user_id', $user->id)));
    }
}
