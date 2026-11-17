<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Library;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Editorial\Contracts\Desks;
use App\Modules\Editorial\Data\DeskData;
use App\Modules\Editorial\Data\StageData;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\StoryWorkflow;
use App\Modules\Editorial\Support\Workflows;
use Illuminate\Support\Facades\DB;

final readonly class EloquentDesks implements Desks
{
    public function __construct(private Workflows $workflows) {}

    public function all(): array
    {
        return array_values(Desk::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()
            ->map(static fn (Desk $desk): DeskData => new DeskData($desk->id, $desk->label()))->all());
    }

    public function of(int $userId): array
    {
        return array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, DB::table('desk_user')->where('user_id', $userId)->pluck('desk_id')->all()));
    }

    public function stages(array $articleIds): array
    {
        if ($articleIds === []) {
            return [];
        }

        $stages = [];

        foreach (StoryWorkflow::query()->with('stage')->whereIn('article_id', $articleIds)->get() as $state) {
            if ($state->stage !== null) {
                $stages[$state->article_id] = new StageData($state->desk_id, $state->stage->label(), $state->stage->kind);
            }
        }

        return $stages;
    }

    public function place(int $articleId, int $deskId, int $startedBy, ?int $writerId): void
    {
        if (StoryWorkflow::query()->whereKey($articleId)->exists()) {
            return;
        }

        $starter = User::query()->find($startedBy);
        $writer = $writerId !== null ? User::query()->find($writerId) : $starter;
        $planned = Desk::query()->with('workflow.stages')->where('is_active', true)->find($deskId);
        $own = $this->workflows->defaultDesk($writer);
        $desk = $own;

        if ($planned instanceof Desk && $starter instanceof User) {
            $override = $starter->can(Permission::EditorialOverride->value);
            $allowed = ($writer instanceof User && $this->workflows->isMember($writer, $planned))
                || $starter->can(Permission::PlanningManage->value)
                || $this->workflows->isDeskEditor($starter, $planned);
            $weaker = $own->enforce_signoff && ! $planned->enforce_signoff;

            if ($allowed && ($override || ! $weaker)) {
                $desk = $planned;
            }
        }

        $first = $desk->workflow->stages->first();

        if ($first !== null) {
            StoryWorkflow::query()->create(['article_id' => $articleId, 'desk_id' => $desk->id, 'stage_id' => $first->id]);
        }
    }
}
