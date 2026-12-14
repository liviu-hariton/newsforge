<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Slugs;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Actions\SaveTerm;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;
use App\Modules\Taxonomy\Support\CategoryTree;
use Illuminate\Support\Str;

final readonly class EloquentTerms implements Terms
{
    public function __construct(private SlugRegistry $slugs, private Editions $editions, private SaveTerm $save) {}

    public function find(string $type, int $id, ?string $locale = null): ?TermData
    {
        return $this->many($type, [$id], $locale)[0] ?? null;
    }

    public function many(string $type, array $ids, ?string $locale = null): array
    {
        if ($ids === []) {
            return [];
        }

        $model = match ($type) {
            self::CATEGORY => Category::class,
            self::TAG => Tag::class,
            self::TOPIC => Topic::class,
            default => null,
        };

        if ($model === null) {
            return [];
        }

        $found = $model::query()->whereKey($ids)->get()->keyBy('id');
        $terms = [];
        $this->slugs->prime($type, array_values(array_map(intval(...), $found->keys()->all())), $locale ?? $this->editions->current());

        foreach ($ids as $id) {
            $term = $found->get($id);

            if ($term instanceof Category || $term instanceof Tag || $term instanceof Topic) {
                $terms[] = $this->data($term, $locale ?? $this->editions->current());
            }
        }

        return $terms;
    }

    public function categoryTrail(int $id, ?string $locale = null): array
    {
        $category = Category::query()->find($id);

        if ($category === null) {
            return [];
        }

        $locale ??= $this->editions->current();

        return [...$category->ancestors()->get()->map(fn (Category $c): TermData => $this->data($c, $locale))->all(), $this->data($category, $locale)];
    }

    public function categoryWithDescendants(int $id): array
    {
        $path = Category::query()->whereKey($id)->value('path');

        if (! is_string($path)) {
            return [];
        }

        return array_values(Category::query()->whereRaw('path <@ ?::ltree', [$path])->get(['id'])->map(static fn (Category $category): int => $category->id)->all());
    }

    public function categoryTree(?string $locale = null): array
    {
        $locale ??= $this->editions->current();
        $rows = CategoryTree::rows(activeOnly: true);
        $this->slugs->prime(self::CATEGORY, array_values(array_map(static fn (array $row): int => $row['category']->id, $rows)), $locale);

        return array_map(fn (array $row): array => ['term' => $this->data($row['category'], $locale), 'depth' => $row['depth']], $rows);
    }

    public function tagIds(array $names, string $locale): array
    {
        $ids = [];

        foreach (array_unique(array_filter(array_map(trim(...), $names))) as $name) {
            $tag = Tag::query()->whereRaw('lower(name->>?) = ?', [$locale, mb_strtolower($name)])->first()
                ?? Tag::query()->whereRaw('slug->>? = ?', [$locale, Str::slug($name)])->first()
                ?? $this->save->handle(new Tag, ['name' => [$locale => $name]]);
            $ids[] = $tag->id;
        }

        return $ids;
    }

    public function all(string $type, ?string $locale = null): array
    {
        $locale ??= $this->editions->current();
        $models = match ($type) {
            self::CATEGORY => Category::query()->where('is_active', true)->orderBy('id')->get(),
            self::TOPIC => Topic::query()->where('is_active', true)->orderBy('id')->get(),
            self::TAG => Tag::query()->orderBy('id')->get(),
            default => null,
        };

        if ($models === null) {
            return [];
        }

        $terms = [];

        foreach ($models as $model) {
            $term = $this->data($model, $locale);

            if ($term->url !== null) {
                $terms[] = $term;
            }
        }

        return $terms;
    }

    public function topics(?string $locale = null): array
    {
        $locale ??= $this->editions->current();

        return array_values(Topic::query()->where('is_active', true)->latest('id')->get()->map(fn (Topic $topic): TermData => $this->data($topic, $locale))->all());
    }

    private function data(Category|Tag|Topic $term, string $locale): TermData
    {
        $default = $this->editions->default();
        $text = static function (Category|Tag|Topic $term, string $field) use ($locale, $default): ?string {
            $value = $term->getTranslation($field, $locale, false) ?: $term->getTranslation($field, $default, false);

            return is_string($value) && $value !== '' ? $value : null;
        };

        $type = match (true) {
            $term instanceof Category => self::CATEGORY,
            $term instanceof Topic => self::TOPIC,
            default => self::TAG,
        };
        $id = $term->id;

        return new TermData(
            type: $type,
            id: $id,
            name: (string) $text($term, $type === self::TOPIC ? 'title' : 'name'),
            url: $this->slugs->url($type, $id, $locale) ?? $this->slugs->url($type, $id, $default),
            description: $text($term, 'description'),
            seoTitle: $text($term, 'seo_title'),
            seoDescription: $text($term, 'seo_description'),
            parentId: $term instanceof Category ? $term->parent_id : null,
            isSeries: $term instanceof Topic && $term->is_series,
            mediaTopic: $term instanceof Category ? $term->media_topic : null,
        );
    }
}
