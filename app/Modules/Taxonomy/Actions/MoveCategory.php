<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use App\Modules\Taxonomy\Models\Category;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Moves a category, with everything below it, under another parent (or to
 * the top level). The subtree's paths are rewritten in one statement.
 */
final readonly class MoveCategory
{
    public function __construct(private ConnectionInterface $db) {}

    public function handle(Category $category, ?Category $parent): Category
    {
        if ($parent instanceof Category && ($parent->is($category) || str_starts_with($parent->path.'.', $category->path.'.'))) {
            throw ValidationException::withMessages(['parent_id' => __('taxonomy.categories.into_itself')]);
        }

        $old = $category->path;
        $new = $parent instanceof Category ? $parent->path.'.'.$category->id : (string) $category->id;

        if ($old === $new) {
            return $category;
        }

        $this->db->transaction(function () use ($category, $parent, $old, $new): void {
            $this->db->update(
                'UPDATE categories SET path = CASE WHEN path = ?::ltree THEN ?::ltree ELSE ?::ltree || subpath(path, nlevel(?::ltree)) END WHERE path <@ ?::ltree',
                [$old, $new, $new, $old, $old],
            );

            $category->forceFill(['parent_id' => $parent?->id, 'path' => $new])->save();
        });

        return $category->refresh();
    }
}
