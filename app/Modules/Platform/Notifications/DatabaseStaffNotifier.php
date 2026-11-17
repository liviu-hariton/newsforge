<?php

declare(strict_types=1);

namespace App\Modules\Platform\Notifications;

use App\Models\User;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use Illuminate\Support\Facades\Notification;

final readonly class DatabaseStaffNotifier implements StaffNotifier
{
    public function notify(array $userIds, AlertType $type, string $title, ?string $body, string $url, ?int $byUserId = null): void
    {
        $ids = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id !== $byUserId)));

        if ($ids === []) {
            return;
        }

        $by = $byUserId !== null ? User::query()->whereKey($byUserId)->value('name') : null;
        $users = User::query()->whereKey($ids)->get();

        // A mail or broadcast that fails must not undo what caused the alert.
        rescue(static fn () => Notification::send($users, new StaffAlert($type, $title, $body, $url, is_string($by) ? $by : null)), report: true);
    }
}
