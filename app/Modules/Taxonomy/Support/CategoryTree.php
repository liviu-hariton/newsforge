<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Support;

use App\Modules\Taxonomy\Models\Category;
use Illuminate\Database\Eloquent\Builder;

/** Every category in tree order: parents before children, siblings by position then name. */
final class CategoryTree
{
    /**
     * @param  list<int>  $without  categories to leave out, with everything below them
     * @return list<array{category: Category, depth: int}>
     */
    public static function rows(array $without = [], bool $activeOnly = false): array
    {
        /** @var array<int, list<Category>> $children */
        $children = [];

        foreach (Category::query()->when($activeOnly, fn (Builder $q): Builder => $q->where('is_active', true))->get() as $category) {
            $children[$category->parent_id ?? 0][] = $category;
        }

        $rows = [];
        $walk = static function (int $parent, int $depth) use (&$walk, &$rows, $children, $without): void {
            $siblings = $children[$parent] ?? [];
            usort($siblings, static fn (Category $a, Category $b): int => [$a->position, mb_strtolower($a->name)] <=> [$b->position, mb_strtolower($b->name)]);

            foreach ($siblings as $category) {
                if (in_array($category->id, $without, true)) {
                    continue;
                }

                $rows[] = ['category' => $category, 'depth' => $depth];
                $walk($category->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $rows;
    }
}
