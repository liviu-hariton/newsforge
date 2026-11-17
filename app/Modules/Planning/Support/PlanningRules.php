<?php

declare(strict_types=1);

namespace App\Modules\Planning\Support;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;

/** Who may do what with a planning item. */
final class PlanningRules
{
    /** Planners edit everything; whoever pitched an idea edits it while it is still an idea. */
    public static function canEdit(User $user, PlanningItem $item): bool
    {
        return $user->can(Permission::PlanningManage->value)
            || ($item->pitched_by === $user->id && $item->status === ItemStatus::Idea);
    }

    /** The assignee or a planner starts the story, once, if they may write stories. */
    public static function canStart(User $user, PlanningItem $item): bool
    {
        return $item->article_id === null
            && $item->status !== ItemStatus::Spiked
            && $user->can(Permission::ContentCreate->value)
            && ($item->assignee_id === $user->id || $user->can(Permission::PlanningManage->value));
    }

    public static function canAssign(User $user): bool
    {
        return $user->can(Permission::PlanningManage->value);
    }
}
