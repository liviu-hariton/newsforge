<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\TermUsages;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a term. A category must be empty (no subcategories, no stories);
 * a tag or topic is taken off its stories. Its old addresses answer 410.
 */
final readonly class DeleteTerm
{
    public function __construct(private ConnectionInterface $db, private SlugRegistry $slugs, private TermUsages $usages) {}

    public function handle(Category|Tag|Topic $term): void
    {
        $type = $term::TYPE;
        $label = $term instanceof Topic ? $term->title : $term->name;

        if ($term instanceof Category) {
            if ($term->children()->exists()) {
                throw ValidationException::withMessages(['term' => __('taxonomy.categories.has_children', ['name' => $label])]);
            }

            $used = $this->usages->counts($type, [$term->id])[$term->id] ?? 0;

            if ($used > 0) {
                throw ValidationException::withMessages(['term' => trans_choice('taxonomy.categories.has_stories', $used, ['name' => $label])]);
            }
        }

        $this->db->transaction(function () use ($term, $type): void {
            $this->slugs->retire($type, $term->id);
            $term->delete();
        });
    }
}
