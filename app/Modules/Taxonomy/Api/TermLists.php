<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Api;

use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\Field;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use App\Modules\Taxonomy\Models\Topic;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the three term resources share: a list in one edition's language
 * (terms with a name in it), the record's public address.
 */
final readonly class TermLists
{
    public function __construct(private SlugRegistry $slugs, private Editions $editions) {}

    /** @return list<Field> */
    public function filters(): array
    {
        return [Field::make('locale', 'enum')->enum($this->editions->enabled())];
    }

    /**
     * @template T of Category|Tag|Topic
     *
     * @param  Builder<T>  $builder
     * @param  'name'|'title'  $nameColumn
     * @param  callable(T, string): array<string, mixed>  $record
     */
    public function page(Builder $builder, string $nameColumn, ApiQuery $query, callable $record): ApiPage
    {
        $locale = $this->locale($query);
        $builder->whereRaw("coalesce({$nameColumn}->>?, '') <> ''", [$locale]);
        $total = (clone $builder)->count();
        [$column, $direction] = $query->order();
        $items = $builder->orderBy($column === 'name' ? $nameColumn.'->'.$locale : $column, $direction)->orderBy('id')->offset($query->offset())->limit($query->perPage)->get();

        $records = [];

        /** @var T $term */
        foreach ($items as $term) {
            $records[] = $record($term, $locale);
        }

        return new ApiPage($records, $total);
    }

    public function locale(ApiQuery $query): string
    {
        $locale = $query->filter('locale');

        return is_string($locale) ? $locale : $this->editions->default();
    }

    public function defaultLocale(): string
    {
        return $this->editions->default();
    }

    public function url(string $type, int $id, string $locale): ?string
    {
        return $this->slugs->url($type, $id, $locale);
    }

    public static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    public static function readOnly(): ApiRefusal
    {
        return new ApiRefusal('not_allowed', 405);
    }
}
