<?php

declare(strict_types=1);

namespace App\Modules\Planning\Contracts;

/** The stories the planning desk linked to an event, for the event's page. */
interface EventCoverage
{
    /** @return list<int> article ids, newest planning first */
    public function articleIds(int $eventId): array;
}
