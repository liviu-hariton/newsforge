<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Http\Controllers\Admin;

use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\Ids;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Newsletters → Lists: each edition's newsletters, written by hand or put together as a digest. */
final class ListController
{
    public function index(): View
    {
        $counts = [];

        foreach (Subscription::query()->toBase()->selectRaw('list_id, status, count(*) as total')->groupBy('list_id', 'status')->get() as $row) {
            if (is_object($row) && is_numeric($row->list_id ?? null) && is_string($row->status ?? null) && is_numeric($row->total ?? null)) {
                $counts[(int) $row->list_id][$row->status] = (int) $row->total;
            }
        }

        return view('newsletters.admin.lists.index', [
            'lists' => NewsletterList::query()->whereNull('archived_at')->orderBy('locale')->orderBy('position')->orderBy('name')->get(),
            'counts' => $counts,
            'confirmed' => SubscriptionStatus::Confirmed->value,
            'pending' => SubscriptionStatus::Pending->value,
        ]);
    }

    public function create(Editions $editions, Terms $terms): View
    {
        return $this->form(new NewsletterList(['locale' => $editions->default(), 'kind' => 'manual', 'is_public' => true, 'max_stories' => 8]), $editions, $terms);
    }

    public function store(Request $request, Editions $editions): RedirectResponse
    {
        $list = NewsletterList::query()->create($this->validated($request, $editions));

        return to_route('admin.newsletters.lists.edit', $list)->with('status', __('newsletters.admin.list_saved'));
    }

    public function edit(NewsletterList $list, Editions $editions, Terms $terms): View
    {
        return $this->form($list, $editions, $terms);
    }

    public function update(Request $request, NewsletterList $list, Editions $editions): RedirectResponse
    {
        $list->update($this->validated($request, $editions));

        return to_route('admin.newsletters.lists.edit', $list)->with('status', __('newsletters.admin.list_saved'));
    }

    /** Archived, not deleted: the subscriptions stay as the record of consent, and nothing is sent to the list again. */
    public function destroy(NewsletterList $list): RedirectResponse
    {
        $list->update(['archived_at' => now(), 'is_public' => false]);

        return to_route('admin.newsletters.lists.index')->with('status', __('newsletters.admin.list_archived'));
    }

    private function form(NewsletterList $list, Editions $editions, Terms $terms): View
    {
        return view('newsletters.admin.lists.form', ['list' => $list, 'editions' => $editions->enabled(), 'categories' => $terms->categoryTree($list->locale)]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Editions $editions): array
    {
        $request->validate([
            'locale' => ['required', Rule::in($editions->enabled())],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'cadence' => ['nullable', 'string', 'max:160'],
            'kind' => ['required', Rule::in(['manual', 'digest'])],
            'category_ids' => ['array'],
            'category_ids.*' => ['integer'],
            'send_time' => ['nullable', 'required_if:kind,digest', 'date_format:H:i'],
            'weekdays' => ['array', 'required_if:kind,digest'],
            'weekdays.*' => ['integer', 'between:1,7'],
            'max_stories' => ['required', 'integer', 'between:1,30'],
            'position' => ['nullable', 'integer', 'between:0,999'],
        ]);

        $ints = static fn (string $key): array => Ids::of($request->input($key, []));

        return [
            'locale' => $request->string('locale')->value(),
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->filled('description') ? $request->string('description')->trim()->value() : null,
            'cadence' => $request->filled('cadence') ? $request->string('cadence')->trim()->value() : null,
            'kind' => $request->string('kind')->value(),
            'category_ids' => $ints('category_ids'),
            'send_time' => $request->filled('send_time') ? $request->string('send_time')->value() : null,
            'weekdays' => $ints('weekdays'),
            'max_stories' => $request->integer('max_stories'),
            'is_public' => $request->boolean('is_public'),
            'position' => $request->integer('position'),
        ];
    }
}
