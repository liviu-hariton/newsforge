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
use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Database\Eloquent\Builder;

/** Published standing pages (about us, contact, the ethics code…), in one edition's language. */
final readonly class PagesResource implements ApiResource
{
    public function __construct(private Renderer $renderer, private SlugRegistry $slugs, private Editions $editions) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'pages',
            fields: [
                Field::make('id', 'integer'),
                Field::make('locale', 'string'),
                Field::make('title', 'string'),
                Field::make('url', 'string')->nullable(),
                Field::make('body_html', 'text'),
                Field::make('published_at', 'datetime')->nullable(),
                Field::make('updated_at', 'datetime')->nullable(),
            ],
            filters: [Field::make('locale', 'enum')->enum($this->editions->enabled())],
            sorts: ['id', '-updated_at', 'updated_at'],
            order: 40,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        $locale = $this->locale($query->filter('locale'));
        $builder = $this->published($locale);
        $total = (clone $builder)->count();
        [$column, $direction] = $query->order();
        $pages = $builder->orderBy($column, $direction)->orderBy('id')->offset($query->offset())->limit($query->perPage)->get();

        return new ApiPage(array_values($pages->map(fn (Page $p): array => $this->record($p, $locale))->all()), $total);
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $page = Page::query()->where('is_published', true)->find((int) $id);

        if (! $page instanceof Page) {
            return null;
        }

        // In the default edition's language, or the first it has.
        $locale = $page->getTranslation('title', $this->editions->default(), false) !== '' ? $this->editions->default() : (array_find($page->getTranslatedLocales('title'), is_string(...)) ?? $this->editions->default());

        return $this->record($page, $locale);
    }

    public function create(array $data, ApiCaller $caller): array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    public function update(string $id, array $data, ApiCaller $caller): ?array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    /** @return Builder<Page> */
    private function published(string $locale): Builder
    {
        return Page::query()->where('is_published', true)->whereRaw("coalesce(title->>?, '') <> ''", [$locale]);
    }

    private function locale(mixed $value): string
    {
        return is_string($value) ? $value : $this->editions->default();
    }

    /** @return array<string, mixed> */
    private function record(Page $page, string $locale): array
    {
        $body = $page->getTranslation('body', $locale, false);

        return [
            'id' => $page->id,
            'locale' => $locale,
            'title' => is_string($title = $page->getTranslation('title', $locale, false)) ? $title : '',
            'url' => $this->slugs->url(Page::TYPE, $page->id, $locale),
            'body_html' => $this->renderer->html(is_array($body) ? $body : null, $locale),
            'published_at' => $page->published_at?->utc()->toIso8601ZuluString(),
            'updated_at' => $page->updated_at?->utc()->toIso8601ZuluString(),
        ];
    }
}
