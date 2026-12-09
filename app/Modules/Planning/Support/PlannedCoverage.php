<?php

declare(strict_types=1);

namespace App\Modules\Planning\Support;

use App\Modules\Planning\Contracts\EventCoverage;
use App\Modules\Planning\Models\PlanningItem;

final readonly class PlannedCoverage implements EventCoverage
{
    public function articleIds(int $eventId): array
    {
        return array_values(PlanningItem::query()->where('event_id', $eventId)->whereNotNull('article_id')->latest('id')->limit(20)->pluck('article_id')
            ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->filter()->all());
    }
}
