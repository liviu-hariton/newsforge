<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A front for one page in one edition: the home ("home", no target) or a
 * category, tag or topic page (kind + target id).
 *
 * @property int $id
 * @property string $kind home|category|tag|topic
 * @property int|null $target_id
 * @property string $locale
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['kind', 'target_id', 'locale'])]
final class Front extends Model
{
    public const string HOME = 'home';

    /** @return HasMany<FrontSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(FrontSlot::class)->orderBy('position')->orderBy('id');
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['target_id' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
