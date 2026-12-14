<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Distribution\Models\SyndicationPartner;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Settings → Syndication: the partners who take the newsroom's stories by
 * feed. A key is shown once, right after it is made or replaced.
 */
final readonly class PartnerController
{
    public function __construct(private Terms $terms) {}

    public function index(): View
    {
        return view('distribution.syndication.index', [
            'partners' => SyndicationPartner::query()->orderBy('name')->get(),
            'categories' => $this->terms->categoryTree(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $key = SyndicationPartner::newKey();
        $user = $request->user();
        $partner = SyndicationPartner::query()->create([...$data, 'key_hash' => SyndicationPartner::hash($key), 'key_hint' => substr($key, 0, 10), 'created_by' => $user instanceof User ? $user->id : null]);
        activity('distribution')->causedBy($user)->performedOn($partner)->log('syndication_partner_added');

        return to_route('admin.syndication.index')->with('syndication_key', ['name' => $partner->name, 'plain' => $key]);
    }

    public function update(Request $request, SyndicationPartner $partner): RedirectResponse
    {
        $partner->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);
        activity('distribution')->causedBy($request->user())->performedOn($partner)->withProperties(['full_text' => $partner->full_text, 'is_active' => $partner->is_active])->log('syndication_partner_changed');

        return to_route('admin.syndication.index')->with('status', __('distribution.syndication.saved', ['name' => $partner->name]));
    }

    public function key(Request $request, SyndicationPartner $partner): RedirectResponse
    {
        $key = SyndicationPartner::newKey();
        $partner->update(['key_hash' => SyndicationPartner::hash($key), 'key_hint' => substr($key, 0, 10)]);
        activity('distribution')->causedBy($request->user())->performedOn($partner)->log('syndication_key_replaced');

        return to_route('admin.syndication.index')->with('syndication_key', ['name' => $partner->name, 'plain' => $key]);
    }

    public function destroy(Request $request, SyndicationPartner $partner): RedirectResponse
    {
        activity('distribution')->causedBy($request->user())->withProperties(['partner' => $partner->name])->log('syndication_partner_removed');
        $partner->delete();

        return to_route('admin.syndication.index')->with('status', __('distribution.syndication.removed', ['name' => $partner->name]));
    }

    /** @return array{name: string, full_text: bool, category_ids: list<int>|null} */
    private function validated(Request $request): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'full_text' => ['boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);
        $ids = array_values(array_unique(array_map(intval(...), array_filter((array) $request->input('category_ids', []), is_numeric(...)))));

        return ['name' => $request->string('name')->trim()->value(), 'full_text' => $request->boolean('full_text'), 'category_ids' => $ids === [] ? null : $ids];
    }
}
