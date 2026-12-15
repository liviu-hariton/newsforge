<?php

declare(strict_types=1);

namespace App\Modules\Wire\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $format rss|ninjs|newsml|demo
 * @property string|null $url
 * @property string|null $auth_header encrypted
 * @property int $interval_minutes
 * @property bool $is_active
 * @property CarbonImmutable|null $last_polled_at
 * @property CarbonImmutable|null $last_success_at
 * @property string|null $last_error
 */
#[Unguarded]
final class WireSource extends Model
{
    /** @return HasMany<WireItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(WireItem::class, 'source_id');
    }

    public function isDue(): bool
    {
        return $this->is_active && ($this->last_polled_at === null || $this->last_polled_at->addMinutes($this->interval_minutes)->lte(now()));
    }

    /** The last failure in words: "http_401" becomes "the feed refused the key (401)". */
    public function errorText(): ?string
    {
        if ($this->last_error === null) {
            return null;
        }

        if (preg_match('/^http_(\d{3})$/', $this->last_error, $match) === 1) {
            return __(in_array($match[1], ['401', '403'], true) ? 'wire.errors.refused' : 'wire.errors.http', ['status' => $match[1]]);
        }

        $key = 'wire.errors.'.$this->last_error;

        return __($key) === $key ? __('wire.errors.unreadable') : __($key);
    }

    protected function casts(): array
    {
        return [
            'auth_header' => 'encrypted',
            'interval_minutes' => 'integer',
            'is_active' => 'boolean',
            'last_polled_at' => 'immutable_datetime',
            'last_success_at' => 'immutable_datetime',
        ];
    }
}
