<?php

declare(strict_types=1);

namespace App\Modules\Platform\Navigation;

use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuItem;

final class Menu implements AdminMenu
{
    /** @var list<MenuItem> */
    private array $items = [];

    public function add(MenuItem $item): void
    {
        $this->items[] = $item;
    }

    public function items(): array
    {
        $items = $this->items;
        usort($items, static fn (MenuItem $a, MenuItem $b): int => [$a->group->position(), $a->order] <=> [$b->group->position(), $b->order]);

        return $items;
    }
}
