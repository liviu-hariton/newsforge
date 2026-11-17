<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\Translatable\HasTranslations;

/**
 * A standing page (about, contact, policies), translatable per edition. A
 * trust role marks the pages the footer and the Organization markup link to.
 *
 * @property int $id
 * @property string $title translated
 * @property string $slug translated
 * @property array<string, mixed>|null $body translated TipTap document
 * @property string|null $seo_title translated
 * @property string|null $seo_description translated
 * @property string|null $trust_role
 * @property bool $is_published
 * @property CarbonImmutable|null $published_at
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['title', 'slug', 'body', 'seo_title', 'seo_description', 'trust_role', 'is_published', 'published_at', 'updated_by'])]
final class Page extends Model
{
    use HasTranslations;

    public const string TYPE = 'page';

    /** @var list<string> */
    public array $translatable = ['title', 'slug', 'body', 'seo_title', 'seo_description'];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
