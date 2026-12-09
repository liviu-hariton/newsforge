<?php

declare(strict_types=1);

namespace App\Modules\Content\Api;

use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Content\Models\Author;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;

/** The newsroom's active authors, as their public profile shows them. */
final readonly class AuthorsResource implements ApiResource
{
    public function __construct(private SlugRegistry $slugs, private Editions $editions, private ApiImage $images) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'authors',
            fields: [
                Field::make('id', 'integer'),
                Field::make('name', 'string'),
                Field::make('url', 'string')->nullable(),
                Field::make('job_title', 'string')->nullable(),
                Field::make('bio', 'text')->nullable(),
                Field::make('expertise', 'strings'),
                Field::make('email', 'string')->nullable(),
                Field::make('profiles', 'strings'),
                Field::make('photo', 'object')->nullable(),
            ],
            filters: [Field::make('locale', 'enum')->enum($this->editions->enabled())],
            sorts: ['name', 'id'],
            order: 30,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        $locale = is_string($query->filter('locale')) ? $query->filter('locale') : $this->editions->default();
        $builder = Author::query()->where('is_active', true);
        $total = (clone $builder)->count();
        [$column, $direction] = $query->order();
        $authors = $builder->orderBy($column, $direction)->orderBy('id')->offset($query->offset())->limit($query->perPage)->get();

        return new ApiPage(array_values($authors->map(fn (Author $a): array => $this->record($a, $locale))->all()), $total);
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $author = Author::query()->where('is_active', true)->find((int) $id);

        return $author instanceof Author ? $this->record($author, $this->editions->default()) : null;
    }

    public function create(array $data, ApiCaller $caller): array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    public function update(string $id, array $data, ApiCaller $caller): ?array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    /** @return array<string, mixed> */
    private function record(Author $author, string $locale): array
    {
        $text = static fn (mixed $value): ?string => is_string($value) && trim($value) !== '' ? $value : null;

        return [
            'id' => $author->id,
            'name' => $author->name,
            'url' => $this->slugs->url(Author::TYPE, $author->id, $locale),
            'job_title' => $text($author->getTranslation('job_title', $locale, false)),
            'bio' => $text($author->getTranslation('bio', $locale, false)),
            'expertise' => array_values(array_filter(array_map(trim(...), explode(',', $text($author->getTranslation('expertise', $locale, false)) ?? '')))),
            'email' => $author->email,
            'profiles' => array_values($author->profiles ?? []),
            'photo' => $this->images->of($author->photo_media_id, $locale),
        ];
    }
}
