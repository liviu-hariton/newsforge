<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Api;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Taxonomy\Models\Topic;

/** Topics and series (a series runs in order, oldest first). */
final readonly class TopicsResource implements ApiResource
{
    public function __construct(private TermLists $terms) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'topics',
            fields: [
                Field::make('id', 'integer'),
                Field::make('name', 'string'),
                Field::make('description', 'text')->nullable(),
                Field::make('is_series', 'boolean'),
                Field::make('url', 'string')->nullable(),
            ],
            filters: $this->terms->filters(),
            sorts: ['name', 'id', '-id'],
            order: 22,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        return $this->terms->page(Topic::query()->where('is_active', true), 'title', $query, $this->record(...));
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $topic = Topic::query()->where('is_active', true)->find((int) $id);

        return $topic instanceof Topic ? $this->record($topic, $this->terms->defaultLocale()) : null;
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
    private function record(Topic $topic, string $locale): array
    {
        return [
            'id' => $topic->id,
            'name' => TermLists::text($topic->getTranslation('title', $locale, false)) ?? '',
            'description' => TermLists::text($topic->getTranslation('description', $locale, false)),
            'is_series' => $topic->is_series,
            'url' => $this->terms->url(Topic::TYPE, $topic->id, $locale),
        ];
    }
}
