<?php

declare(strict_types=1);

namespace App\Modules\Push\Contracts;

/** What the site footer needs for its "Get alerts" button; null while no Push service is on. */
interface PushPage
{
    /** @return array{key: string, subscribe: string, unsubscribe: string, worker: string}|null */
    public function forPage(): ?array;
}
