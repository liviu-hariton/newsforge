<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Http\Controllers;

use App\Modules\Taxonomy\Actions\DeleteTerm;
use App\Modules\Taxonomy\Actions\SaveTerm;
use App\Modules\Taxonomy\Contracts\TermUsages;
use App\Modules\Taxonomy\Http\Requests\TermRequest;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TagController
{
    public function index(Request $request, TermUsages $usages): View
    {
        $search = $request->string('q')->trim()->value();
        $items = Tag::query()
            ->when($search !== '', static fn (Builder $q): Builder => $q->whereRaw('name::text ILIKE ?', ['%'.$search.'%']))
            ->orderByRaw('name->>? ASC', [app()->getLocale()])
            ->paginate(min(100, max(10, $request->integer('per_page', 50))))->withQueryString();

        return view('taxonomy.tags.index', [
            'items' => $items,
            'search' => $search,
            'counts' => $usages->counts(Tag::TYPE, array_values($items->getCollection()->map(static fn (Tag $term): int => $term->id)->all())),
        ]);
    }

    public function create(): View
    {
        return view('taxonomy.tags.form', ['term' => new Tag]);
    }

    public function store(TermRequest $request, SaveTerm $save): RedirectResponse
    {
        $tag = $save->handle(new Tag, $request->termData());

        return to_route('admin.taxonomy.tags.index')->with('status', __('taxonomy.tags.created', ['name' => $tag instanceof Tag ? $tag->name : '']));
    }

    public function edit(Tag $tag): View
    {
        return view('taxonomy.tags.form', ['term' => $tag]);
    }

    public function update(TermRequest $request, SaveTerm $save, Tag $tag): RedirectResponse
    {
        $save->handle($tag, $request->termData());

        return to_route('admin.taxonomy.tags.index')->with('status', __('taxonomy.tags.saved', ['name' => $tag->name]));
    }

    public function destroy(DeleteTerm $delete, Tag $tag): RedirectResponse
    {
        $delete->handle($tag);

        return to_route('admin.taxonomy.tags.index')->with('status', __('taxonomy.tags.deleted', ['name' => $tag->name]));
    }
}
