<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Models\User;
use App\Modules\Content\Data\TakedownReason;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $article_id
 * @property TakedownReason $reason
 * @property string|null $reference
 * @property string|null $note
 * @property bool $public_notice
 * @property array<string, mixed> $snapshot what readers saw, frozen
 * @property string|null $url
 * @property int|null $taken_by
 * @property CarbonImmutable|null $lifted_at
 * @property int|null $lifted_by
 * @property string|null $lift_note
 * @property CarbonImmutable $created_at
 * @property-read Article $article
 * @property-read User|null $taker
 * @property-read User|null $lifter
 */
#[Unguarded]
final class LegalTakedown extends Model
{
    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** @return BelongsTo<User, $this> */
    public function taker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    /** @return BelongsTo<User, $this> */
    public function lifter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lifted_by');
    }

    public function isActive(): bool
    {
        return $this->lifted_at === null;
    }

    protected function casts(): array
    {
        return [
            'reason' => TakedownReason::class,
            'public_notice' => 'boolean',
            'snapshot' => 'array',
            'lifted_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
