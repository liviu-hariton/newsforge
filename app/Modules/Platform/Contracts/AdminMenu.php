<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\MenuItem;

interface AdminMenu
{
    public function add(MenuItem $item): void;

    /**
     * Entries in sidebar order.
     *
     * @return list<MenuItem>
     */
    public function items(): array;
}
