<?php

declare(strict_types=1);

namespace App\Modules\Trust\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kind
 * @property string $name
 * @property string $entity
 * @property string|null $country
 * @property string|null $share
 * @property string|null $through
 * @property string|null $note
 * @property int $position
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('ownership_owners')]
#[Fillable(['kind', 'name', 'entity', 'country', 'share', 'through', 'note', 'position'])]
final class Owner extends Model
{
    public const array KINDS = ['direct', 'indirect', 'beneficial'];

    public const array ENTITIES = ['person', 'company', 'public_body', 'other'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
