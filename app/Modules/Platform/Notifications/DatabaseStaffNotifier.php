<?php

declare(strict_types=1);

namespace App\Modules\Platform\Notifications;

use App\Models\User;
use App\Modules\Platform\Chat\ChatAlerts;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use Closure;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Traits\Localizable;

final readonly class DatabaseStaffNotifier implements StaffNotifier
{
    use Localizable;

    public function __construct(private ChatAlerts $chat) {}

    public function notify(array $userIds, AlertType $type, string|Closure $title, string|Closure|null $body, string $url, ?int $byUserId = null): void
    {
        $by = $byUserId !== null ? User::query()->whereKey($byUserId)->value('name') : null;
        $by = is_string($by) ? $by : null;

        // The newsroom's chat channel, whoever the alert is for.
        rescue(fn () => $this->chat->announce($type, $title, $body, $url, $by), report: true);

        $ids = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id !== $byUserId)));

        if ($ids === []) {
            return;
        }

        // One alert per admin language, its text built in that language.
        foreach (User::query()->whereKey($ids)->get()->groupBy(static fn (User $user): string => $user->preferredLocale()) as $locale => $users) {
            $this->withLocale((string) $locale, static function () use ($users, $type, $title, $body, $url, $by): void {
                $alert = new StaffAlert($type, $title instanceof Closure ? $title() : $title, $body instanceof Closure ? $body() : $body, $url, $by);

                // A mail or broadcast that fails must not undo what caused the alert.
                rescue(static fn () => Notification::send($users, $alert), report: true);
            });
        }
    }
}
