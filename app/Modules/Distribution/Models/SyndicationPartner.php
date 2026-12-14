<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $key_hash
 * @property string $key_hint
 * @property bool $full_text
 * @property list<int>|null $category_ids
 * @property bool $is_active
 * @property int $requests
 * @property CarbonImmutable|null $last_used_at
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
final class SyndicationPartner extends Model
{
    public const string PREFIX = 'nfs_';

    /** A new key: the partner's to keep, shown once. */
    public static function newKey(): string
    {
        return self::PREFIX.Str::random(40);
    }

    public static function hash(string $key): string
    {
        return hash('sha256', $key);
    }

    protected function casts(): array
    {
        return [
            'full_text' => 'boolean',
            'category_ids' => 'array',
            'is_active' => 'boolean',
            'requests' => 'integer',
            'last_used_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
