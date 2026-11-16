<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Models;

use App\Modules\Taxonomy\Database\Factories\TagFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A tag. Its public page lists the stories tagged with it.
 *
 * @property int $id
 * @property string $name translated
 * @property string $slug translated
 * @property string|null $description translated
 * @property string|null $seo_title translated
 * @property string|null $seo_description translated
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug', 'description', 'seo_title', 'seo_description'])]
#[UseFactory(TagFactory::class)]
final class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    use HasTranslations;

    public const string TYPE = 'tag';

    /** @var list<string> */
    public array $translatable = ['name', 'slug', 'description', 'seo_title', 'seo_description'];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
