<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Http\Controllers;

use App\Modules\Taxonomy\Actions\DeleteTerm;
use App\Modules\Taxonomy\Actions\SaveTerm;
use App\Modules\Taxonomy\Contracts\TermUsages;
use App\Modules\Taxonomy\Http\Requests\TermRequest;
use App\Modules\Taxonomy\Models\Topic;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TopicController
{
    public function index(Request $request, TermUsages $usages): View
    {
        $search = $request->string('q')->trim()->value();
        $items = Topic::query()
            ->when($search !== '', static fn (Builder $q): Builder => $q->whereRaw('title::text ILIKE ?', ['%'.$search.'%']))
            ->latest('id')
            ->paginate(min(100, max(10, $request->integer('per_page', 50))))->withQueryString();

        return view('taxonomy.topics.index', [
            'items' => $items,
            'search' => $search,
            'counts' => $usages->counts(Topic::TYPE, array_values($items->getCollection()->map(static fn (Topic $term): int => $term->id)->all())),
        ]);
    }

    public function create(): View
    {
        return view('taxonomy.topics.form', ['term' => new Topic(['is_active' => true])]);
    }

    public function store(TermRequest $request, SaveTerm $save): RedirectResponse
    {
        $topic = $save->handle(new Topic, $request->termData());

        return to_route('admin.taxonomy.topics.index')->with('status', __('taxonomy.topics.created', ['name' => $topic instanceof Topic ? $topic->title : '']));
    }

    public function edit(Topic $topic): View
    {
        return view('taxonomy.topics.form', ['term' => $topic]);
    }

    public function update(TermRequest $request, SaveTerm $save, Topic $topic): RedirectResponse
    {
        $save->handle($topic, $request->termData());

        return to_route('admin.taxonomy.topics.index')->with('status', __('taxonomy.topics.saved', ['name' => $topic->title]));
    }

    public function destroy(DeleteTerm $delete, Topic $topic): RedirectResponse
    {
        $delete->handle($topic);

        return to_route('admin.taxonomy.topics.index')->with('status', __('taxonomy.topics.deleted', ['name' => $topic->title]));
    }
}
