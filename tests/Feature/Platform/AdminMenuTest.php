<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;

/** The opening tag of a group in the sidebar, or null when the group is not there. */
function menuGroupTag(string $html, MenuGroup $group): ?string
{
    return preg_match('/<details[^>]*data-nf-menu-group="'.$group->value.'"[^>]*>/', $html, $match) === 1 ? $match[0] : null;
}

it('opens a long menu at the newsroom and at the current page', function (): void {
    $owner = $this->actingAs(adminUser());

    $dashboard = (string) $owner->get(route('admin.dashboard'))->assertOk()->getContent();
    expect(menuGroupTag($dashboard, MenuGroup::Newsroom))->toContain(' open')->not->toContain('data-nf-here')
        ->and(menuGroupTag($dashboard, MenuGroup::Site))->not->toContain(' open')
        ->and(menuGroupTag($dashboard, MenuGroup::Community))->not->toContain(' open');

    $comments = (string) $owner->get(route('admin.comments.index'))->assertOk()->getContent();
    expect(menuGroupTag($comments, MenuGroup::Community))->toContain('data-nf-here')->toContain(' open')
        ->and(menuGroupTag($comments, MenuGroup::Site))->not->toContain(' open');
});

it('shows a short menu whole, and leaves out groups without an entry for the person', function (): void {
    $html = (string) $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.dashboard'))->assertOk()->getContent();

    expect(menuGroupTag($html, MenuGroup::Community))->toContain(' open')
        ->and(menuGroupTag($html, MenuGroup::Readership))->toContain(' open')
        ->and(menuGroupTag($html, MenuGroup::Newsroom))->toBeNull()
        ->and(menuGroupTag($html, MenuGroup::Site))->toBeNull();
});

it('keeps only the dashboard and settings outside the groups, and gives every entry its own icon', function (): void {
    $items = collect(resolve(AdminMenu::class)->items());

    expect($items->filter(static fn (MenuItem $item): bool => $item->group->label() === null)->pluck('route')->diff(['admin.kit'])->values()->all())
        ->toBe(['admin.dashboard', 'admin.settings'])
        ->and($items->pluck('icon')->duplicates()->all())->toBe([]);
});

it('names every group in both languages', function (string $locale): void {
    app()->setLocale($locale);

    foreach (MenuGroup::cases() as $group) {
        expect($group->label())->not->toBe('platform.menu.groups.'.$group->value);
    }
})->with(['ro', 'en']);
