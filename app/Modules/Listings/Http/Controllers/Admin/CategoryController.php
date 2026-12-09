<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers\Admin;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Listings → Categories: per type, named in every language; deleting one leaves its listings without a category. */
final class CategoryController
{
    public function index(): View
    {
        return view('listings.admin.categories', [
            'categories' => ListingCategory::query()->orderBy('type')->orderBy('position')->orderBy('id')->get()->groupBy('type'),
            'counts' => Listing::query()->toBase()->whereNotNull('category_id')->select('category_id')->selectRaw('count(*) as n')->groupBy('category_id')->pluck('n', 'category_id')->all(),
            'locales' => config()->array('newsforge.editions.locales'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $last = ListingCategory::query()->where('type', $data['type'])->max('position');
        ListingCategory::query()->create([...$data, 'position' => (is_numeric($last) ? (int) $last : -1) + 1]);

        return back()->with('status', __('listings.admin.category_saved'));
    }

    public function update(Request $request, ListingCategory $category): RedirectResponse
    {
        $request->merge(['type' => $category->type]);
        $category->update($this->validated($request, $category));

        return back()->with('status', __('listings.admin.category_saved'));
    }

    public function destroy(ListingCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('status', __('listings.admin.category_deleted'));
    }

    /** @return array{type: string, name: array<string, string>, slug: string, position?: int} */
    private function validated(Request $request, ?ListingCategory $category): array
    {
        $locales = array_values(array_filter(config()->array('newsforge.editions.locales'), is_string(...)));
        $first = $locales[0] ?? 'ro';
        $request->validate([
            'type' => ['required', Rule::in(Listing::TYPES)],
            'name' => ['required', 'array'],
            'name.'.$first => ['required', 'string', 'max:80'],
            'name.*' => ['nullable', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['name.'.$first => mb_strtolower((string) __('listings.admin.category_name'))]);
        $type = $request->string('type')->value();
        $names = array_filter(array_map(static fn (mixed $n): string => is_string($n) ? trim($n) : '', array_intersect_key((array) $request->input('name', []), array_flip($locales))), static fn (string $n): bool => $n !== '');
        $slug = Str::slug($request->filled('slug') ? $request->string('slug')->value() : (string) ($names[$first] ?? '')) ?: 'categorie';

        $taken = ListingCategory::query()->where('type', $type)->where('slug', $slug)->when($category instanceof ListingCategory, static fn (Builder $q): Builder => $q->whereKeyNot($category?->id))->exists();

        if ($taken) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        return array_filter(['type' => $type, 'name' => $names, 'slug' => $slug, 'position' => $request->filled('position') ? $request->integer('position') : null], static fn (mixed $v): bool => $v !== null);
    }
}
