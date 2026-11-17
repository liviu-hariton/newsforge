<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Controllers;

use App\Modules\Fronts\Models\Menu;
use App\Modules\Fronts\Models\MenuItem;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Menus per location and edition: links to sections, topics or any address. */
final class MenuController
{
    public function edit(Editions $editions, Terms $terms, string $location, string $locale): View
    {
        abort_unless($editions->isEnabled($locale), 404);
        $menu = Menu::query()->firstOrCreate(['location' => $location, 'locale' => $locale]);

        return view('fronts.admin.menu', [
            'menu' => $menu->load('items'),
            'categories' => $terms->categoryTree($locale),
            'topics' => $terms->topics($locale),
            'editions' => $editions->enabled(),
        ]);
    }

    public function store(Request $request, Editions $editions, string $location, string $locale): RedirectResponse
    {
        abort_unless($editions->isEnabled($locale), 404);
        $data = $this->validated($request);
        $menu = Menu::query()->firstOrCreate(['location' => $location, 'locale' => $locale]);
        $last = $menu->items()->max('position');
        $menu->items()->create($data + ['position' => (is_numeric($last) ? (int) $last : 0) + 1]);

        return back()->with('status', __('fronts.menus.added'));
    }

    public function update(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $menuItem->update($this->validated($request));

        return back()->with('status', __('fronts.menus.saved'));
    }

    public function move(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $items = MenuItem::query()->where('menu_id', $menuItem->menu_id)->orderBy('position')->orderBy('id')->get()->values();
        $index = $items->search(static fn (MenuItem $i): bool => $i->id === $menuItem->id);
        $swap = is_int($index) ? $index + ($request->string('direction')->value() === 'up' ? -1 : 1) : -1;

        if (is_int($index) && $swap >= 0 && $swap < $items->count()) {
            $order = $items->all();
            [$order[$index], $order[$swap]] = [$order[$swap], $order[$index]];

            foreach ($order as $position => $entry) {
                $entry->update(['position' => $position]);
            }
        }

        return back();
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        $menuItem->delete();

        return back()->with('status', __('fronts.menus.deleted'));
    }

    /** @return array{label: string, target_type: string|null, target_id: int|null, url: string|null} */
    private function validated(Request $request): array
    {
        $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'target' => ['required', 'string', 'regex:/^(category|topic):\d+$|^url$/'],
            'url' => [Rule::requiredIf($request->input('target') === 'url'), 'nullable', 'string', 'max:500', 'regex:~^(https?://|/)~'],
        ]);

        $target = $request->string('target')->value();

        if ($target === 'url') {
            return ['label' => $request->string('label')->trim()->value(), 'target_type' => null, 'target_id' => null, 'url' => $request->string('url')->value()];
        }

        [$type, $id] = explode(':', $target);

        return ['label' => $request->string('label')->trim()->value(), 'target_type' => $type, 'target_id' => (int) $id, 'url' => null];
    }
}
