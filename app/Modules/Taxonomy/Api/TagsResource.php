<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Api;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Taxonomy\Models\Tag;

/** Tags. */
final readonly class TagsResource implements ApiResource
{
    public function __construct(private TermLists $terms) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'tags',
            fields: [
                Field::make('id', 'integer'),
                Field::make('name', 'string'),
                Field::make('description', 'text')->nullable(),
                Field::make('url', 'string')->nullable(),
            ],
            filters: $this->terms->filters(),
            sorts: ['name', 'id', '-id'],
            order: 21,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        return $this->terms->page(Tag::query(), 'name', $query, $this->record(...));
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $tag = Tag::query()->find((int) $id);

        return $tag instanceof Tag ? $this->record($tag, $this->terms->defaultLocale()) : null;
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
    private function record(Tag $tag, string $locale): array
    {
        return [
            'id' => $tag->id,
            'name' => TermLists::text($tag->getTranslation('name', $locale, false)) ?? '',
            'description' => TermLists::text($tag->getTranslation('description', $locale, false)),
            'url' => $this->terms->url(Tag::TYPE, $tag->id, $locale),
        ];
    }
}
