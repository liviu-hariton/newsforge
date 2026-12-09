<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Api;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Taxonomy\Models\Category;

/** Sections, with their place in the tree (parent_id) and order among their siblings. */
final readonly class CategoriesResource implements ApiResource
{
    public function __construct(private TermLists $terms) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'categories',
            fields: [
                Field::make('id', 'integer'),
                Field::make('parent_id', 'integer')->nullable(),
                Field::make('position', 'integer'),
                Field::make('name', 'string'),
                Field::make('description', 'text')->nullable(),
                Field::make('url', 'string')->nullable(),
            ],
            filters: $this->terms->filters(),
            sorts: ['path', 'name', 'id'],
            order: 20,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        return $this->terms->page(Category::query()->where('is_active', true), 'name', $query, $this->record(...));
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $category = Category::query()->where('is_active', true)->find((int) $id);

        return $category instanceof Category ? $this->record($category, $this->terms->defaultLocale()) : null;
    }

    public function create(array $data, ApiCaller $caller): array
    {
        throw TermLists::readOnly();
    }

    public function update(string $id, array $data, ApiCaller $caller): ?array
    {
        throw TermLists::readOnly();
    }

    /** @return array<string, mixed> */
    private function record(Category $category, string $locale): array
    {
        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'position' => $category->position,
            'name' => TermLists::text($category->getTranslation('name', $locale, false)) ?? '',
            'description' => TermLists::text($category->getTranslation('description', $locale, false)),
            'url' => $this->terms->url(Category::TYPE, $category->id, $locale),
        ];
    }
}
