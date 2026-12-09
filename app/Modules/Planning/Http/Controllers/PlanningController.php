<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Editorial\Contracts\Desks;
use App\Modules\Editorial\Data\DeskData;
use App\Modules\Listings\Contracts\Listings;
use App\Modules\Listings\Data\EventSummary;
use App\Modules\Planning\Actions\SaveItem;
use App\Modules\Planning\Actions\StartStory;
use App\Modules\Planning\Data\ItemFormat;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Planning\Support\Board;
use App\Modules\Planning\Support\PlanningRules;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The planning board and its items. */
final class PlanningController
{
    public function board(Request $request, Board $board, Desks $desks): View
    {
        $day = $this->day($request);
        $desk = $request->filled('desk') ? $request->integer('desk') : null;

        return view('planning.board', [
            'day' => $day,
            'desk' => $desk,
            'desks' => $desks->all(),
            'deskNames' => collect($desks->all())->mapWithKeys(static fn (DeskData $d): array => [$d->id => $d->name])->all(),
            'days' => array_map(static fn (int $offset): CarbonImmutable => $day->addDays($offset), [-1, 0, 1, 2, 3]),
            'user' => $this->user($request),
            ...$board->day($day, $desk),
        ]);
    }

    public function create(Request $request, Desks $desks): View
    {
        $user = $this->user($request);
        $mine = $desks->of($user->id);

        return $this->form(new PlanningItem(['format' => ItemFormat::Text, 'status' => ItemStatus::Idea, 'day' => $request->filled('day') ? $this->day($request) : null, 'desk_id' => $mine[0] ?? null]), $user);
    }

    public function store(Request $request, SaveItem $save): RedirectResponse
    {
        $user = $this->user($request);
        $item = $save->handle(new PlanningItem, $this->validated($request, $user), $user->id);

        return $this->toBoard($item, __('planning.saved'));
    }

    public function edit(Request $request, PlanningItem $planningItem): View
    {
        $user = $this->user($request);
        abort_unless(PlanningRules::canEdit($user, $planningItem), 403);

        return $this->form($planningItem, $user);
    }

    public function update(Request $request, SaveItem $save, PlanningItem $planningItem): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(PlanningRules::canEdit($user, $planningItem), 403);
        $save->handle($planningItem, $this->validated($request, $user), $user->id);

        return $this->toBoard($planningItem, __('planning.saved'));
    }

    public function start(Request $request, StartStory $start, PlanningItem $planningItem): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(PlanningRules::canStart($user, $planningItem), 403);

        return to_route('admin.content.articles.edit', $start->handle($planningItem, $user->id))->with('status', __('planning.started'));
    }

    public function spike(Request $request, PlanningItem $planningItem): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(PlanningRules::canEdit($user, $planningItem) && $planningItem->article_id === null, 403);
        $planningItem->update(['status' => ItemStatus::Spiked]);

        return $this->toBoard($planningItem, __('planning.spiked'));
    }

    private function form(PlanningItem $item, User $user): View
    {
        return view('planning.form', [
            'item' => $item,
            'desks' => resolve(Desks::class)->all(),
            'formats' => ItemFormat::cases(),
            'staff' => User::query()->orderBy('name')->get(['id', 'name']),
            'canAssign' => PlanningRules::canAssign($user),
            'story' => $item->article_id !== null ? resolve(Stories::class)->find($item->article_id) : null,
            'events' => $this->events($item),
        ]);
    }

    /**
     * Events that have not ended, plus the one already linked.
     *
     * @return list<EventSummary>
     */
    private function events(PlanningItem $item): array
    {
        $listings = resolve(Listings::class);
        $events = $listings->upcomingEvents(limit: 200);
        $linked = $item->event_id !== null ? $listings->event($item->event_id) : null;

        if ($linked instanceof EventSummary && ! in_array($linked->id, array_map(static fn (EventSummary $e): int => $e->id, $events), true)) {
            array_unshift($events, $linked);
        }

        return $events;
    }

    /**
     * @return array{title: string, angle: ?string, desk_id: ?int, day: ?string, due_at: ?string, length: ?string, format: string, needs_photo: bool, photo_note: ?string, event_id: ?int, assignee_id?: ?int, photographer_id?: ?int}
     */
    private function validated(Request $request, User $user): array
    {
        $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'angle' => ['nullable', 'string', 'max:3000'],
            'desk_id' => ['nullable', 'integer', 'exists:desks,id'],
            'day' => ['nullable', 'date'],
            'due_at' => ['nullable', 'date'],
            'length' => ['nullable', 'string', 'max:40'],
            'format' => ['required', Rule::enum(ItemFormat::class)],
            'photo_note' => ['nullable', 'string', 'max:300'],
            'event_id' => ['nullable', 'integer', Rule::exists('listings', 'id')->where('type', 'event')],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'photographer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $data = [
            'title' => $request->string('title')->value(),
            'angle' => $request->filled('angle') ? $request->string('angle')->value() : null,
            'desk_id' => $request->filled('desk_id') ? $request->integer('desk_id') : null,
            'day' => $request->filled('day') ? $request->date('day')?->toDateString() : null,
            'due_at' => $request->filled('due_at') ? $request->string('due_at')->value() : null,
            'length' => $request->filled('length') ? $request->string('length')->value() : null,
            'format' => $request->string('format')->value(),
            'needs_photo' => $request->boolean('needs_photo'),
            'photo_note' => $request->filled('photo_note') ? $request->string('photo_note')->value() : null,
            'event_id' => $request->filled('event_id') ? $request->integer('event_id') : null,
        ];

        // Without planning rights, a pitch goes only to a desk its author belongs to.
        if (! PlanningRules::canAssign($user) && $data['desk_id'] !== null && ! in_array($data['desk_id'], resolve(Desks::class)->of($user->id), true)) {
            throw ValidationException::withMessages(['desk_id' => __('planning.not_your_desk')]);
        }

        // Only planners hand out stories and photo assignments.
        if (PlanningRules::canAssign($user)) {
            $data['assignee_id'] = $request->filled('assignee_id') ? $request->integer('assignee_id') : null;
            $data['photographer_id'] = $request->filled('photographer_id') ? $request->integer('photographer_id') : null;
        }

        return $data;
    }

    private function day(Request $request): CarbonImmutable
    {
        $raw = $request->string('day')->value();

        return $raw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1 ? CarbonImmutable::parse($raw)->startOfDay() : CarbonImmutable::today();
    }

    private function toBoard(PlanningItem $item, mixed $message): RedirectResponse
    {
        return to_route('admin.planning.board', array_filter(['day' => $item->day?->toDateString()]))->with('status', is_string($message) ? $message : '');
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
