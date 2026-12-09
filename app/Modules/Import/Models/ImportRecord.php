<?php

declare(strict_types=1);

namespace App\Modules\Import\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * What a source item became (per site), so a second import of the same site
 * skips it and links point at the right record.
 *
 * @property int $id
 * @property string $site
 * @property string $kind
 * @property string $source_id
 * @property int $target_id
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['site', 'kind', 'source_id', 'target_id'])]
final class ImportRecord extends Model
{
    public const null UPDATED_AT = null;

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['target_id' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
