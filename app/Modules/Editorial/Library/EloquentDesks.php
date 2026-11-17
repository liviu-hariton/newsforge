<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Library;

use App\Modules\Editorial\Contracts\Desks;
use App\Modules\Editorial\Data\DeskData;
use App\Modules\Editorial\Data\StageData;
use App\Modules\Editorial\Models\Desk;
use App\Modules\Editorial\Models\StoryWorkflow;
use Illuminate\Support\Facades\DB;

final readonly class EloquentDesks implements Desks
{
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

    public function place(int $articleId, int $deskId): void
    {
        $desk = Desk::query()->with('workflow.stages')->where('is_active', true)->find($deskId);
        $first = $desk?->workflow->stages->first();

        if ($desk instanceof Desk && $first !== null && ! StoryWorkflow::query()->whereKey($articleId)->exists()) {
            StoryWorkflow::query()->create(['article_id' => $articleId, 'desk_id' => $desk->id, 'stage_id' => $first->id]);
        }
    }
}
