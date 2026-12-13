<?php

declare(strict_types=1);

namespace App\Modules\Live\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Live\Models\Coverage;
use App\Modules\Platform\Data\DashboardAlert;
use App\Support\Text;

/** Live coverage running now: one click to its console. */
final readonly class LiveDashboard
{
    public function __construct(private Stories $stories) {}

    /** @return list<DashboardAlert> */
    public function alerts(User $user): array
    {
        if (! $user->can(Permission::LivePost->value)) {
            return [];
        }

        $coverages = Coverage::query()->whereNotNull('started_at')->whereNull('ended_at')->latest('started_at')->limit(3)->get();
        $stories = $this->stories->many(array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $coverages->pluck('article_id')->all())));
        $alerts = [];

        foreach ($coverages as $coverage) {
            $story = $stories[$coverage->article_id] ?? null;

            if ($story instanceof StoryData) {
                $alerts[] = new DashboardAlert(
                    DashboardAlert::INFO,
                    Text::t('live.dashboard.running', ['since' => $coverage->started_at?->diffForHumans(['parts' => 1]) ?? '']),
                    $story->headline,
                    route('admin.live.console', $story->id),
                    Text::t('live.dashboard.console'),
                );
            }
        }

        return $alerts;
    }
}
