<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A source or an expert. Phone, e-mail and other channels are encrypted at
 * rest and hidden until someone asks to see them (and that is logged).
 *
 * @property int $id
 * @property string $name
 * @property string|null $organisation
 * @property string|null $role
 * @property string|null $notes
 * @property string|null $email encrypted at rest
 * @property string|null $phone encrypted at rest
 * @property string|null $other encrypted at rest (Signal, address…)
 * @property bool $is_sensitive a protected source: only its author and those who manage contacts see it
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User|null $creator
 * @property-read Collection<int, ContactLink> $links
 */
#[Fillable(['name', 'organisation', 'role', 'notes', 'email', 'phone', 'other', 'is_sensitive', 'created_by'])]
#[Hidden(['email', 'phone', 'other'])]
final class Contact extends Model
{
    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<ContactLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(ContactLink::class);
    }

    public function hasDetails(): bool
    {
        return $this->getRawOriginal('email') !== null || $this->getRawOriginal('phone') !== null || $this->getRawOriginal('other') !== null;
    }

    protected function casts(): array
    {
        return ['email' => 'encrypted', 'phone' => 'encrypted', 'other' => 'encrypted', 'is_sensitive' => 'boolean', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
