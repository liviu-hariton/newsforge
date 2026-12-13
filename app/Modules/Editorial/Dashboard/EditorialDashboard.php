<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Platform\Data\DashboardPanel;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * "Waiting for you": the drafts someone may move on now. A story assigned to
 * the person, or one being edited or waiting for sign-off on a desk they
 * edit (any desk with the override). Their own stories wait for others, so
 * they are left out unless assigned back to them. Oldest wait first.
 */
final readonly class EditorialDashboard
{
    private const int LIMIT = 8;

    public function __construct(private Stories $stories) {}

    public function waiting(User $user): ?DashboardPanel
    {
        if (! $user->can(Permission::ContentCreate->value)) {
            return null;
        }

        $override = $user->can(Permission::EditorialOverride->value);
        $editedDesks = DB::table('desk_user')->where('user_id', $user->id)->where('is_editor', true)->pluck('desk_id')->all();

        $rows = StoryWorkflow::query()
            ->with(['stage', 'desk'])
            ->where(static fn (Builder $query): Builder => $query
                ->where('assignee_id', $user->id)
                ->orWhere(static fn (Builder $desk): Builder => $desk
                    ->whereHas('stage', static fn (Builder $stage): Builder => $stage->whereIn('kind', [StageKind::Editing->value, StageKind::Signoff->value]))
                    ->unless($override, static fn (Builder $mine): Builder => $mine->whereIn('desk_id', $editedDesks))))
            ->oldest('updated_at')
            ->limit(self::LIMIT * 4)
            ->get();

        $stories = $this->stories->many(array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $rows->pluck('article_id')->all())));
        $items = [];

        foreach ($rows as $row) {
            $story = $stories[$row->article_id] ?? null;

            if (! $story instanceof StoryData || $story->status !== ArticleStatus::Draft || ($row->assignee_id !== $user->id && $this->wrote($user, $story))) {
                continue;
            }

            $items[] = [
                'story' => $story,
                'stage' => $row->stage?->label() ?? '',
                'kind' => $row->stage?->kind instanceof StageKind ? $row->stage->kind->badge() : 'draft',
                'desk' => $row->desk?->label(),
                'since' => $row->updated_at,
                'assigned' => $row->assignee_id === $user->id,
            ];

            if (count($items) === self::LIMIT) {
                break;
            }
        }

        if ($items === []) {
            return null;
        }

        return new DashboardPanel(Text::t('editorial.dashboard.waiting'), 'editorial.dashboard.waiting', ['items' => $items], DashboardPanel::MAIN);
    }

    private function wrote(User $user, StoryData $story): bool
    {
        return $story->createdBy === $user->id || in_array($user->id, $story->authorUserIds, true);
    }
}
