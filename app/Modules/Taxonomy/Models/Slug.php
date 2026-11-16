<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * One public path in one edition. Only the slug registry writes these.
 *
 * @property int $id
 * @property string $locale
 * @property string $path without leading or trailing slash, e.g. "sport/fotbal"
 * @property string $sluggable_type e.g. "article", "category"
 * @property int $sluggable_id
 * @property bool $is_current
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['locale', 'path', 'sluggable_type', 'sluggable_id', 'is_current'])]
final class Slug extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'sluggable_id' => 'integer',
            'is_current' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
