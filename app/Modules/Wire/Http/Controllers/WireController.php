<?php

declare(strict_types=1);

namespace App\Modules\Wire\Http\Controllers;

use App\Models\User;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Wire\Actions\RewriteItem;
use App\Modules\Wire\Models\WireItem;
use App\Modules\Wire\Models\WireSource;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Wire (wire.view): the items read from the feeds, to rewrite from or set aside. */
final readonly class WireController
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), [WireItem::NEW, WireItem::USED, WireItem::DISMISSED, 'all'], true) ? (string) $request->query('status') : WireItem::NEW;
        $source = $request->integer('source') ?: null;
        $q = trim($request->string('q')->value());

        $query = WireItem::query()->with('source:id,name');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($source !== null) {
            $query->where('source_id', $source);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('headline', 'ilike', $like)->orWhere('summary', 'ilike', $like);
            });
        }

        $items = $query->orderByDesc('published_at')->orderByDesc('id')->paginate(40)->withQueryString();

        return view('wire.index', [
            'items' => $items,
            'sources' => WireSource::query()->orderBy('name')->get(['id', 'name', 'last_error', 'is_active']),
            'status' => $status,
            'source' => $source,
            'q' => $q,
        ]);
    }

    public function show(WireItem $wireItem, Editions $editions): View
    {
        return view('wire.show', ['item' => $wireItem->load('source:id,name'), 'editions' => $editions->enabled(), 'default' => $editions->default()]);
    }

    public function rewrite(Request $request, RewriteItem $rewrite, Editions $editions, WireItem $wireItem): RedirectResponse
    {
        $item = $wireItem;
        $user = $request->user();
        abort_unless($user instanceof User && $user->can('content.create'), 403);
        $request->validate(['locale' => ['nullable', Rule::in($editions->enabled())]]);
        $id = $rewrite->handle($item, $user, $request->string('locale', $item->language !== null && in_array($item->language, $editions->enabled(), true) ? $item->language : $editions->default())->value());

        return to_route('admin.content.articles.edit', $id)->with('status', __('wire.rewritten'));
    }

    public function dismiss(Request $request, WireItem $wireItem): RedirectResponse
    {
        $item = $wireItem;
        // A story was written from it: it stays rewritten, with its link to the story.
        abort_if($item->status === WireItem::USED || $item->article_id !== null, 409);
        $user = $request->user();
        $item->forceFill(['status' => $item->status === WireItem::DISMISSED ? WireItem::NEW : WireItem::DISMISSED, 'handled_by' => $user instanceof User ? $user->id : null])->save();

        return back()->with('status', __($item->status === WireItem::DISMISSED ? 'wire.dismissed' : 'wire.restored'));
    }
}
