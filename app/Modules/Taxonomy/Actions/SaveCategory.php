<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use App\Modules\Taxonomy\Models\Category;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates or changes a category in every edition at once, moves it when its
 * parent changes, and claims the nested addresses of its subtree.
 */
final readonly class SaveCategory
{
    public function __construct(
        private ConnectionInterface $db,
        private MoveCategory $move,
        private SyncCategorySlugs $slugs,
    ) {}

    /**
     * @param  array{parent_id: int|null, name: array<string, string>, slug?: array<string, string|null>, description?: array<string, string|null>, seo_title?: array<string, string|null>, seo_description?: array<string, string|null>, position?: int, is_active?: bool, media_topic?: string|null}  $data
     */
    public function handle(Category $category, array $data): Category
    {
        return $this->db->transaction(function () use ($category, $data): Category {
            $parent = $data['parent_id'] === null ? null : Category::query()->findOrFail($data['parent_id']);

            if ($category->exists && $category->parent_id !== $parent?->id) {
                $category = $this->move->handle($category, $parent);
            } elseif (! $category->exists) {
                $category->parent_id = $parent?->id;
            }

            Translations::fill($category, $data, ['name', 'description', 'seo_title', 'seo_description'], 'name');
            $category->position = $data['position'] ?? 0;
            $category->is_active = $data['is_active'] ?? true;
            $category->media_topic = array_key_exists('media_topic', $data) ? $data['media_topic'] : $category->media_topic;
            $category->save();

            $this->slugs->handle($category);

            return $category->refresh();
        });
    }
}
