<?php

declare(strict_types=1);

namespace App\Modules\Planning\Panels;

use App\Models\User;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Planning\Models\PlanningItem;
use Illuminate\Contracts\View\View;

/** The plan behind a story, in the story editor: angle, deadline, photo assignment. */
final readonly class PlanningPanel implements EditorPanel
{
    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        $item = PlanningItem::query()->with(['photographer:id,name', 'assignee:id,name'])->where('article_id', $articleId)->first();

        return $item instanceof PlanningItem ? view('planning.panel', ['item' => $item, 'canPlan' => $user->can('planning.view')]) : null;
    }

    public function forms(int $articleId, User $user): ?View
    {
        return null;
    }
}
