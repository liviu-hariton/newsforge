<?php

declare(strict_types=1);

namespace App\Modules\Planning\Actions;

use App\Modules\Planning\Data\ItemAssigned;
use App\Modules\Planning\Data\ItemStatus;
use App\Modules\Planning\Models\PlanningItem;
use Carbon\CarbonImmutable;

/**
 * Saves an idea or an assignment. Giving an idea an assignee makes it
 * assigned; new assignees (writer or photographer) are told.
 */
final readonly class SaveItem
{
    /**
     * @param  array{title: string, angle: ?string, desk_id: ?int, day: ?string, due_at: ?string, length: ?string, format: string, needs_photo: bool, photo_note: ?string, event_id?: ?int, assignee_id?: ?int, photographer_id?: ?int, source?: string}  $data
     */
    public function handle(PlanningItem $item, array $data, int $userId): PlanningItem
    {
        $before = ['story' => $item->assignee_id, 'photo' => $item->photographer_id];
        $creating = ! $item->exists;

        $item->fill([
            'title' => trim($data['title']),
            'angle' => $data['angle'] !== null && trim($data['angle']) !== '' ? trim($data['angle']) : null,
            'desk_id' => $data['desk_id'],
            'day' => $data['day'],
            'due_at' => $data['due_at'] !== null && $data['due_at'] !== '' ? CarbonImmutable::parse($data['due_at'], config()->string('app.timezone')) : null,
            'length' => $data['length'] !== null && trim($data['length']) !== '' ? trim($data['length']) : null,
            'format' => $data['format'],
            'needs_photo' => $data['needs_photo'],
            'photo_note' => $data['photo_note'] !== null && trim($data['photo_note']) !== '' ? trim($data['photo_note']) : null,
        ]);

        if (array_key_exists('event_id', $data)) {
            $item->event_id = $data['event_id'];
        }

        if (array_key_exists('assignee_id', $data)) {
            $item->assignee_id = $data['assignee_id'];
        }

        if (array_key_exists('photographer_id', $data)) {
            $item->photographer_id = $data['photographer_id'];
        }

        if ($creating) {
            $item->pitched_by = $userId;
            $item->source = $data['source'] ?? 'staff';
            $item->status = ItemStatus::Idea;
        }

        if ($item->status === ItemStatus::Idea && $item->assignee_id !== null) {
            $item->status = ItemStatus::Assigned;
        } elseif ($item->status === ItemStatus::Assigned && $item->assignee_id === null) {
            $item->status = ItemStatus::Idea;
        }

        $item->save();

        foreach (['story' => $item->assignee_id, 'photo' => $item->photographer_id] as $role => $assignee) {
            if ($assignee !== null && $assignee !== $before[$role] && $assignee !== $userId) {
                event(new ItemAssigned($item->id, $assignee, $role, $userId));
            }
        }

        return $item;
    }
}
