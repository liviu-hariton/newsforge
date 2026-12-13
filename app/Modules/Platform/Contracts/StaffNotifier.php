<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\AlertType;
use Closure;

/**
 * Tells staff about something that needs them (assignments, sign-offs, a
 * story sent back). Nobody is told about their own action.
 *
 * Text the system writes (labels, dates, sentences from the language files)
 * goes in as a closure: it is built once per admin language, so each person
 * reads it in their own. Text people wrote (headlines, notes) goes in as is.
 */
interface StaffNotifier
{
    /**
     * @param  list<int>  $userIds
     * @param  string|Closure(): string  $title
     * @param  string|Closure(): ?string|null  $body
     */
    public function notify(array $userIds, AlertType $type, string|Closure $title, string|Closure|null $body, string $url, ?int $byUserId = null): void;
}
