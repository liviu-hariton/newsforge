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

    /** Puts a new story on a desk (planning starts stories on the planned desk). */
    public function place(int $articleId, int $deskId): void;
}
