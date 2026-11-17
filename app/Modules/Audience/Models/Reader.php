<?php

declare(strict_types=1);

namespace App\Modules\Audience\Models;

use App\Modules\Audience\Data\ReaderView;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Override;

/**
 * A reader's account, signed in through the `reader` guard.
 *
 * @property int $id
 * @property string $email
 * @property string|null $password
 * @property string $name
 * @property string $locale
 * @property array<string, mixed>|null $preferences
 * @property bool $history_enabled
 * @property CarbonImmutable|null $email_verified_at
 * @property CarbonImmutable|null $last_login_at
 * @property CarbonImmutable|null $banned_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ReaderIdentity> $identities
 */
#[Fillable(['email', 'password', 'name', 'locale', 'preferences', 'history_enabled', 'email_verified_at', 'last_login_at', 'banned_at'])]
#[Hidden(['password', 'remember_token'])]
final class Reader extends Authenticatable
{
    use Notifiable;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['locale' => 'ro', 'history_enabled' => false];

    /** @return HasMany<ReaderIdentity, $this> */
    public function identities(): HasMany
    {
        return $this->hasMany(ReaderIdentity::class);
    }

    public function toView(): ReaderView
    {
        $prefs = is_array($this->preferences) ? $this->preferences : [];

        return new ReaderView(
            id: $this->id,
            email: $this->email,
            name: $this->name,
            locale: $this->locale,
            verified: $this->email_verified_at instanceof CarbonImmutable,
            hasPassword: $this->password !== null,
            historyEnabled: $this->history_enabled,
            theme: in_array($prefs['theme'] ?? null, ['light', 'dark'], true) ? $prefs['theme'] : 'auto',
            largeText: ($prefs['large_text'] ?? false) === true,
            createdAt: $this->created_at,
        );
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'preferences' => 'array',
            'history_enabled' => 'boolean',
            'email_verified_at' => 'immutable_datetime',
            'last_login_at' => 'immutable_datetime',
            'banned_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
