<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Controllers;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Fronts\Data\SlotType;
use App\Modules\Fronts\Models\Front;
use App\Modules\Fronts\Models\FrontSlot;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class FrontController
{
    public function index(Editions $editions, Terms $terms): View
    {
        $locale = $editions->default();
        $custom = Front::query()->has('slots')->get(['kind', 'target_id', 'locale'])->map(static fn (Front $f): string => $f->kind.':'.$f->target_id.':'.$f->locale)->all();

        return view('fronts.admin.index', [
            'editions' => $editions->enabled(),
            'categories' => array_values(array_filter($terms->categoryTree($locale), static fn (array $row): bool => $row['depth'] <= 1)),
            'custom' => $custom,
            'locale' => $locale,
        ]);
    }

    public function edit(Editions $editions, Terms $terms, Articles $articles, string $kind, string $locale, ?int $target = null): View
    {
        abort_unless($editions->isEnabled($locale), 404);
        abort_if($kind === 'category' && ($target === null || ! $terms->find(Terms::CATEGORY, $target, $locale) instanceof TermData), 404);

        $front = Front::query()->firstOrCreate(['kind' => $kind === 'home' ? Front::HOME : Terms::CATEGORY, 'target_id' => $kind === 'home' ? null : $target, 'locale' => $locale]);
        $front->load('slots');
        $pinnedIds = array_values(array_unique(array_merge(...array_map(static fn (FrontSlot $s): array => $s->pinnedIds(), $front->slots->all()) ?: [[]])));
        $pinned = [];

        foreach ($articles->many($pinnedIds) as $story) {
            $pinned[$story->id] = $story->headline;
        }

        return view('fronts.admin.edit', [
            'front' => $front,
            'target' => $kind === 'category' && $target !== null ? $terms->find(Terms::CATEGORY, $target, $locale) : null,
            'types' => SlotType::cases(),
            'categories' => $terms->categoryTree($locale),
            'topics' => $terms->topics($locale),
            'pinned' => $pinned,
        ]);
    }

    public function addSlot(Request $request, Front $front): RedirectResponse
    {
        $request->validate(['type' => ['required', Rule::enum(SlotType::class)]]);
        $last = $front->slots()->max('position');
        $front->slots()->create(['type' => $request->string('type')->value(), 'position' => (is_numeric($last) ? (int) $last : 0) + 1]);

        return back()->with('status', __('fronts.slot_added'));
    }

    public function updateSlot(Request $request, FrontSlot $slot): RedirectResponse
    {
        $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'count' => ['nullable', 'integer', 'min:1', 'max:24'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'topic_id' => ['nullable', 'integer', 'exists:topics,id'],
            'pinned' => ['nullable', 'array', 'max:24'],
            'pinned.*' => ['integer', 'exists:articles,id'],
        ]);

        $slot->update([
            'title' => $request->filled('title') ? $request->string('title')->trim()->value() : null,
            'settings' => array_filter([
                'count' => $request->filled('count') ? $request->integer('count') : null,
                'category_id' => $request->filled('category_id') ? $request->integer('category_id') : null,
                'topic_id' => $request->filled('topic_id') ? $request->integer('topic_id') : null,
            ], static fn (?int $v): bool => $v !== null) ?: null,
            'pinned' => array_values(array_unique(array_map(intval(...), array_filter((array) $request->input('pinned', []), is_numeric(...))))) ?: null,
        ]);

        return back()->with('status', __('fronts.slot_saved'));
    }

    public function moveSlot(Request $request, FrontSlot $slot): RedirectResponse
    {
        $slots = FrontSlot::query()->where('front_id', $slot->front_id)->orderBy('position')->orderBy('id')->get()->values();
        $index = $slots->search(static fn (FrontSlot $s): bool => $s->id === $slot->id);
        $swap = is_int($index) ? $index + ($request->string('direction')->value() === 'up' ? -1 : 1) : -1;

        if (is_int($index) && $swap >= 0 && $swap < $slots->count()) {
            $order = $slots->all();
            [$order[$index], $order[$swap]] = [$order[$swap], $order[$index]];

            foreach ($order as $position => $item) {
                $item->update(['position' => $position]);
            }
        }

        return back();
    }

    public function deleteSlot(FrontSlot $slot): RedirectResponse
    {
        $slot->delete();

        return back()->with('status', __('fronts.slot_deleted'));
    }

    public function reset(Front $front): RedirectResponse
    {
        $front->slots()->delete();

        return back()->with('status', __('fronts.reset_done'));
    }

    /** Live stories for the pin pickers, newest first, by headline or id. */
    public function stories(Request $request, Articles $articles): JsonResponse
    {
        $locale = $request->filled('locale') ? $request->string('locale')->value() : null;

        return response()->json(array_map(static fn (ArticleSummary $s): array => ['id' => $s->id, 'headline' => $s->headline, 'published' => $s->publishedAt->toIso8601String()], $articles->search($request->string('q')->value(), $locale, 15)));
    }
}
