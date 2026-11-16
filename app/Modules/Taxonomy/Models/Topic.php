<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Models;

use App\Modules\Taxonomy\Database\Factories\TopicFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A topic page or series: a dossier that collects a running story (PLAN ›
 * Public site). A series runs in order.
 *
 * @property int $id
 * @property string $title translated
 * @property string $slug translated
 * @property string|null $description translated
 * @property string|null $seo_title translated
 * @property string|null $seo_description translated
 * @property bool $is_series
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['title', 'slug', 'description', 'seo_title', 'seo_description', 'is_series', 'is_active'])]
#[UseFactory(TopicFactory::class)]
final class Topic extends Model
{
    /** @use HasFactory<TopicFactory> */
    use HasFactory;

    use HasTranslations;

    public const string TYPE = 'topic';

    /** @var list<string> */
    public array $translatable = ['title', 'slug', 'description', 'seo_title', 'seo_description'];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_series' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
