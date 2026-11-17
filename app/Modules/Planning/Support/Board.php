<?php

declare(strict_types=1);

namespace App\Modules\Planning\Support;

use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Editorial\Contracts\Desks;
use App\Modules\Editorial\Data\StageData;
use App\Modules\Editorial\Data\StageKind;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The daily budget (mockups/ScreenPlanning): ideas, assignments, stories in
 * progress and filed stories for one day and, optionally, one desk.
 * Undated ideas and assignments show on today's board so nothing is lost.
 */
final readonly class Board
{
    public function __construct(private Stories $stories, private Desks $desks) {}

    /**
     * @return array{columns: array<string, list<array{item: PlanningItem, story: StoryData|null, stage: StageData|null}>>, counts: array<string, int>, photoless: int}
     */
    public function day(CarbonImmutable $day, ?int $deskId): array
    {
        $today = $day->isSameDay(CarbonImmutable::today());
        $items = PlanningItem::query()->with(['assignee:id,name', 'photographer:id,name', 'pitcher:id,name'])
            ->where('status', '!=', ItemStatus::Spiked)
            ->where(static fn (Builder $q): Builder => $q->whereDate('day', $day)->when($today, static fn (Builder $q): Builder => $q->orWhereNull('day')))
            ->when($deskId !== null, static fn (Builder $q): Builder => $q->where('desk_id', $deskId))
            ->orderByRaw('due_at IS NULL')->oldest('due_at')->orderBy('id')
            ->get();

        $articleIds = array_values(array_filter($items->pluck('article_id')->all(), is_int(...)));
        $stories = $this->stories->many($articleIds);
        $stages = $this->desks->stages($articleIds);
        $columns = ['ideas' => [], 'assigned' => [], 'progress' => [], 'filed' => []];
        $published = 0;

        foreach ($items as $item) {
            $story = $item->article_id !== null ? ($stories[$item->article_id] ?? null) : null;
            $stage = $item->article_id !== null ? ($stages[$item->article_id] ?? null) : null;
            $card = ['item' => $item, 'story' => $story, 'stage' => $stage];

            if ($story instanceof StoryData && $story->status === ArticleStatus::Published) {
                $published++;

                continue;
            }

            $column = match (true) {
                $story instanceof StoryData && ($story->status === ArticleStatus::Scheduled || in_array($stage?->kind, [StageKind::Signoff, StageKind::Ready], true)) => 'filed',
                $story instanceof StoryData => 'progress',
                $item->status === ItemStatus::Assigned => 'assigned',
                default => 'ideas',
            };

            $columns[$column][] = $card;
        }

        $open = $items->filter(static fn (PlanningItem $item): bool => $item->status !== ItemStatus::Spiked);

        return [
            'columns' => $columns,
            'counts' => [
                'planned' => count($columns['assigned']) + count($columns['progress']) + count($columns['filed']),
                'filed' => count($columns['filed']),
                'published' => $published,
                'photos' => $open->filter(static fn (PlanningItem $item): bool => $item->needs_photo && $item->photographer_id === null)->count(),
                'unassigned' => $open->filter(static fn (PlanningItem $item): bool => $item->assignee_id === null && $item->day !== null)->count(),
            ],
            // Due today without a photographer while they need one: the warning above the board.
            'photoless' => $open->filter(static fn (PlanningItem $item): bool => $item->needs_photo && $item->photographer_id === null && $item->due_at !== null && $item->due_at->isToday())->count(),
        ];
    }
}
