<?php

declare(strict_types=1);

namespace App\Modules\Planning\Listeners;

use App\Modules\Planning\Data\ItemAssigned;
use App\Modules\Planning\Models\PlanningItem;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;

/** The reporter or photographer given an assignment is told, with the deadline. */
final readonly class NotifyAssignment
{
    public function __construct(private StaffNotifier $notifier) {}

    public function handle(ItemAssigned $event): void
    {
        $item = PlanningItem::query()->find($event->itemId);

        if (! $item instanceof PlanningItem) {
            return;
        }

        // Built in each recipient's admin language.
        $details = static function () use ($item, $event): ?string {
            $due = $item->due_at?->timezone(config()->string('app.timezone'))->translatedFormat('j M, H:i');
            $parts = array_filter([
                $event->role === 'photo' ? (string) __('planning.alert_photo') : null,
                $due !== null ? (string) __('planning.due', ['time' => $due]) : null,
                $item->angle,
            ]);

            return $parts === [] ? null : implode(' · ', $parts);
        };

        $this->notifier->notify([$event->userId], AlertType::Assigned, $item->title, $details, route('admin.planning.board', array_filter(['day' => $item->day?->toDateString()])), $event->byUserId);
    }
}
