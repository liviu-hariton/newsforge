<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Models\Category;

/**
 * Claims the nested addresses of a category and everything below it in every
 * edition: "sport/fotbal". Run after a rename, a slug change or a move; the
 * old addresses then redirect.
 */
final readonly class SyncCategorySlugs
{
    public function __construct(private ClaimSlug $claim, private Editions $editions) {}

    public function handle(Category $category): void
    {
        $subtree = Category::query()->whereRaw('path <@ ?::ltree', [$category->path])->orderByRaw('nlevel(path)')->get();
        $all = Category::query()->whereRaw('path @> ?::ltree', [$category->path])->get()->concat($subtree)->keyBy('id');

        foreach ($this->editions->enabled() as $locale) {
            foreach ($subtree as $node) {
                $segments = [];

                foreach (explode('.', $node->path) as $id) {
                    $level = $all->get((int) $id);
                    $segment = $level?->getTranslation('slug', $locale, false) ?: $level?->getTranslation('slug', $this->editions->default(), false);
                    $segments[] = is_string($segment) ? $segment : '';
                }

                $own = array_pop($segments);
                $this->claim->handle(Category::TYPE, $node->id, $locale, (string) $own, implode('/', $segments), generated: false);
            }
        }
    }
}
