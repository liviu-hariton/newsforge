<?php

declare(strict_types=1);

namespace App\Modules\Listings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A category of one listing type ("Concerte", "Imobiliare", "IT"), named in
 * every edition.
 *
 * @property int $id
 * @property string $type
 * @property string $name translated
 * @property string $slug
 * @property int $position
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['type', 'name', 'slug', 'position'])]
final class ListingCategory extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    public function nameIn(string $locale): string
    {
        $name = $this->getTranslation('name', $locale, true);

        return is_string($name) ? $name : '';
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['position' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
