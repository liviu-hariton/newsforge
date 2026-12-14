<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $reader_id
 * @property int $article_id
 * @property string $token_hash
 * @property string $token
 * @property int $opens
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
final class GiftLink extends Model
{
    protected function casts(): array
    {
        return ['token' => 'encrypted', 'opens' => 'integer', 'expires_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
