<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Http\Controllers;

use App\Modules\Taxonomy\Actions\DeleteTerm;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\TermUsages;
use App\Modules\Taxonomy\Http\Requests\TermRequest;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Support\CategoryTree;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CategoryController
{
    public function index(TermUsages $usages, SlugRegistry $slugs): View
    {
        $tree = CategoryTree::rows();
        $ids = array_map(static fn (array $row): int => $row['category']->id, $tree);
        $paths = [];

        foreach ($ids as $id) {
            $paths[$id] = $slugs->currentPath(Category::TYPE, $id, app()->getLocale());
        }

        return view('taxonomy.categories.index', [
            'tree' => $tree,
            'counts' => $usages->counts(Category::TYPE, $ids),
            'paths' => $paths,
        ]);
    }

    public function create(Request $request): View
    {
        $category = new Category(['is_active' => true, 'position' => 0]);
        $category->parent_id = $request->filled('parent') ? $request->integer('parent') : null;

        return $this->form($category);
    }

    public function store(TermRequest $request, SaveCategory $save): RedirectResponse
    {
        /** @var array{parent_id: int|null, name: array<string, string>} $data */
        $data = $request->termData();
        $category = $save->handle(new Category, $data);

        return to_route('admin.taxonomy.categories.index')->with('status', __('taxonomy.categories.created', ['name' => $category->name]));
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(TermRequest $request, SaveCategory $save, Category $category): RedirectResponse
    {
        /** @var array{parent_id: int|null, name: array<string, string>} $data */
        $data = $request->termData();
        $save->handle($category, $data);

        return to_route('admin.taxonomy.categories.index')->with('status', __('taxonomy.categories.saved', ['name' => $category->name]));
    }

    public function destroy(DeleteTerm $delete, Category $category): RedirectResponse
    {
        $delete->handle($category);

        return to_route('admin.taxonomy.categories.index')->with('status', __('taxonomy.categories.deleted', ['name' => $category->name]));
    }

    private function form(Category $category): View
    {
        return view('taxonomy.categories.form', [
            'category' => $category,
            'parents' => CategoryTree::rows($category->exists ? [$category->id] : []),
        ]);
    }
}
