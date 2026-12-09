<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Support;

use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\TaxonomyImport;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Support\Str;

final readonly class ImportedTerms implements TaxonomyImport
{
    public function __construct(private SaveCategory $save, private SlugRegistry $slugs) {}

    public function category(string $name, ?string $slug, ?int $parentId, ?string $description, string $locale): int
    {
        $slug = Str::slug($slug ?? '') ?: (Str::slug($name) ?: 'categorie');
        $existing = Category::query()->where('parent_id', $parentId)->whereRaw('slug->>? = ?', [$locale, $slug])->first();

        if ($existing instanceof Category) {
            return $existing->id;
        }

        // The address under the parent must be free: a page or another record may hold it.
        $prefix = $parentId === null ? '' : (string) $this->slugs->currentPath(Category::TYPE, $parentId, $locale);
        $candidate = $slug;
        $n = 2;

        while (! $this->slugs->isAvailable($locale, ltrim($prefix.'/'.$candidate, '/'))) {
            $candidate = $slug.'-'.$n++;
        }

        $position = Category::query()->where('parent_id', $parentId)->max('position');

        return $this->save->handle(new Category, [
            'parent_id' => $parentId,
            'name' => [$locale => mb_substr(trim($name), 0, 120) ?: $candidate],
            'slug' => [$locale => $candidate],
            'description' => $description !== null && trim($description) !== '' ? [$locale => mb_substr(trim(strip_tags($description)), 0, 1000)] : [],
            'position' => (is_numeric($position) ? (int) $position : -1) + 1,
        ])->id;
    }
}
