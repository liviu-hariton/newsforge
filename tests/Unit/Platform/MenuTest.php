<?php

declare(strict_types=1);

use App\Modules\Platform\Data\MenuGroup;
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

it('keeps a group together, in the order of the groups', function (): void {
    $menu = new Menu;
    $menu->add(new MenuItem('settings', 'admin.settings', 'settings', 'admin.settings.*', 10));
    $menu->add(new MenuItem('ads', 'admin.ads', 'news', 'admin.ads.*', 5, group: MenuGroup::Readership));
    $menu->add(new MenuItem('wire', 'admin.wire', 'rss', 'admin.wire.*', 30, group: MenuGroup::Newsroom));
    $menu->add(new MenuItem('stories', 'admin.stories', 'news', 'admin.stories.*', 20, group: MenuGroup::Newsroom));
    $menu->add(new MenuItem('dashboard', 'admin.dashboard', 'home', 'admin.dashboard', 90, group: MenuGroup::Top));

    expect(array_map(static fn (MenuItem $item): string => $item->label, $menu->items()))
        ->toBe(['dashboard', 'stories', 'wire', 'ads', 'settings']);
});
