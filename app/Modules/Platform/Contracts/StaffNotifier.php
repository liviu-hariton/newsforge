<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\AlertType;

/**
 * Tells staff about something that needs them (assignments, sign-offs, a
 * story sent back). Nobody is told about their own action.
 */
interface StaffNotifier
{
    /** @param list<int> $userIds */
    public function notify(array $userIds, AlertType $type, string $title, ?string $body, string $url, ?int $byUserId = null): void;
}
