<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Contracts;

use App\Modules\Editorial\Data\DeskData;
use App\Modules\Editorial\Data\StageData;

/** The newsroom's desks and where stories stand, for planning and notifications. */
interface Desks
{
    /** @return list<DeskData> active desks, in the newsroom's order */
    public function all(): array;

    /** @return list<int> the desks the user belongs to */
    public function of(int $userId): array;

    /**
     * @param  list<int>  $articleIds
     * @return array<int, StageData> keyed by story; stories the workflow has not seen yet are left out
     */
    public function stages(array $articleIds): array;

    /**
     * Puts a new story on the planned desk when the rules for changing desks
     * allow it (the writer belongs to it, or the starter plans or edits it,
     * and its sign-off is not weaker than the writer's own desk without the
     * override); otherwise the writer's own desk is used.
     */
    public function place(int $articleId, int $deskId, int $startedBy, ?int $writerId): void;
}
