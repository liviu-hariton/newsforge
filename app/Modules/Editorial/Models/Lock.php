<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * @property int $article_id
 * @property int $user_id
 * @property CarbonImmutable $acquired_at
 * @property CarbonImmutable $heartbeat_at
 * @property-read User $user
 */
#[Table('story_locks')]
#[Fillable(['article_id', 'user_id', 'acquired_at', 'heartbeat_at'])]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class Lock extends Model
{
    /** Seconds without a heartbeat after which a lock is free. */
    public const int STALE_AFTER = 120;

    #[Override]
    protected $primaryKey = 'article_id';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isStale(): bool
    {
        return $this->heartbeat_at->lessThan(now()->subSeconds(self::STALE_AFTER));
    }

    protected function casts(): array
    {
        return ['acquired_at' => 'immutable_datetime', 'heartbeat_at' => 'immutable_datetime'];
    }
}
