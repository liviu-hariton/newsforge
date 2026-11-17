<?php

declare(strict_types=1);

namespace App\Modules\Audience\Contracts;

/** The groups a reader is in, for access rules (members, partners, schools). */
interface ReaderGroups
{
    /** @return list<int> group ids: added by hand, or by a confirmed address at the group's domain */
    public function of(int $readerId): array;

    /** @return list<array{id: int, name: string}> by name */
    public function all(): array;
}
