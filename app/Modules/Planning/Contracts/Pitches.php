<?php

declare(strict_types=1);

namespace App\Modules\Planning\Contracts;

/** Ideas from outside the planning desk (a reader's question), added as ideas on the board. */
interface Pitches
{
    /** @return int the planning item's id */
    public function pitch(string $title, ?string $angle, string $source, int $userId): int;

    /** The planning item's address in the admin. */
    public function url(int $id): string;
}
