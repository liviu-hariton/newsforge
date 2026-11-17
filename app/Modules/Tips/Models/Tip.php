<?php

declare(strict_types=1);

namespace App\Modules\Tips\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $message encrypted at rest
 * @property string|null $name encrypted at rest
 * @property string|null $contact encrypted at rest
 * @property string $locale
 * @property string $status new, reviewing, closed
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Collection<int, TipFile> $files
 */
#[Fillable(['message', 'name', 'contact', 'locale', 'status'])]
final class Tip extends Model
{
    public const array STATUSES = ['new', 'reviewing', 'closed'];

    /** @return HasMany<TipFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(TipFile::class);
    }

    protected function casts(): array
    {
        return ['message' => 'encrypted', 'name' => 'encrypted', 'contact' => 'encrypted', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
