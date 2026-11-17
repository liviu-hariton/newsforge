<?php

declare(strict_types=1);

namespace App\Modules\Tips\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tip_id
 * @property string $path on the private disk, a random name; the contents are encrypted
 * @property string $name the file's original name, encrypted at rest
 * @property string $mime
 * @property int $size bytes, before encryption
 * @property CarbonImmutable $created_at
 */
#[Fillable(['tip_id', 'path', 'name', 'mime', 'size', 'created_at'])]
final class TipFile extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'size' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
