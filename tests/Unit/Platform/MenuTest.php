<?php

declare(strict_types=1);

use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Navigation\Menu;

it('lists menu entries in order, whatever order modules add them', function (): void {
    $menu = new Menu;
    $menu->add(new MenuItem('settings', 'admin.settings', 'settings', 'admin.settings.*', 900));
    $menu->add(new MenuItem('articles', 'admin.articles.index', 'news', 'admin.articles.*', 20));
    $menu->add(new MenuItem('dashboard', 'admin.dashboard', 'home', 'admin.dashboard', 10));

    expect(array_map(static fn (MenuItem $item): string => $item->label, $menu->items()))
        ->toBe(['dashboard', 'articles', 'settings']);
});
