<?php

declare(strict_types=1);

namespace App\Modules\Listings\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Platform\Data\DashboardAlert;
use App\Support\Text;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Listings on the dashboard: reports past the newsroom's target, and submissions waiting for a first review. */
final readonly class ListingsDashboard
{
    /** @return list<DashboardAlert> */
    public function alerts(User $user): array
    {
        if (! $user->can(Permission::ListingsModerate->value)) {
            return [];
        }

        $hours = max(1, config()->integer('newsforge.moderation.report_target_hours', 24));
        $alerts = [];
        $overdue = $this->overdue($hours)->count();
        $oldest = $this->overdue($hours)->oldest('created_at')->first()?->created_at;

        if ($overdue > 0 && $oldest !== null) {
            $alerts[] = new DashboardAlert(
                DashboardAlert::DANGER,
                Text::choice('listings.dashboard.overdue', $overdue, ['hours' => $hours]),
                Text::t('listings.dashboard.oldest', ['ago' => $oldest->diffForHumans()]),
                route('admin.listings.reports'),
                Text::t('listings.dashboard.review'),
            );
        }

        $pending = Listing::query()->where('status', 'pending')->count();
        $since = Listing::query()->where('status', 'pending')->min('submitted_at');

        if ($pending > 0) {
            $alerts[] = new DashboardAlert(
                DashboardAlert::INFO,
                Text::choice('listings.dashboard.pending', $pending),
                is_string($since) ? Text::t('listings.dashboard.since', ['ago' => CarbonImmutable::parse($since)->diffForHumans()]) : null,
                route('admin.listings.index', ['tab' => 'pending']),
                Text::t('listings.dashboard.review'),
            );
        }

        return $alerts;
    }

    /** @return Builder<ListingReport> */
    private function overdue(int $hours): Builder
    {
        return ListingReport::query()->where('status', 'open')->where('created_at', '<', now()->subHours($hours));
    }
}
