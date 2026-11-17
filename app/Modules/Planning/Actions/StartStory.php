<?php

declare(strict_types=1);

namespace App\Modules\Planning\Actions;

use App\Modules\Content\Contracts\Stories;
use App\Modules\Editorial\Contracts\Desks;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Support\Facades\DB;

/**
 * Turns a planning item into a draft story: the title as headline, the angle
 * as standfirst, the assignee as byline, on the planned desk.
 */
final readonly class StartStory
{
    public function __construct(private Stories $stories, private Desks $desks, private Editions $editions) {}

    public function handle(PlanningItem $item, int $userId): int
    {
        return DB::transaction(function () use ($item, $userId): int {
            $locked = PlanningItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($locked->article_id !== null) {
                return $locked->article_id;
            }

            $articleId = $this->stories->start($locked->title, $locked->angle, $this->editions->default(), $userId, $locked->assignee_id ?? $userId);

            if ($locked->desk_id !== null) {
                $this->desks->place($articleId, $locked->desk_id, $userId, $locked->assignee_id ?? $userId);
            }

            $locked->update(['article_id' => $articleId, 'status' => ItemStatus::Started, 'assignee_id' => $locked->assignee_id ?? $userId]);

            return $articleId;
        });
    }
}
