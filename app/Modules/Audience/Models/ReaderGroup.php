<?php

declare(strict_types=1);

namespace App\Modules\Audience\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string|null $email_domain readers with a confirmed address here are members
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Fillable(['name', 'description', 'email_domain'])]
final class ReaderGroup extends Model
{
    /** @return BelongsToMany<Reader, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Reader::class, 'reader_group_members')->withPivot('created_at');
    }

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
