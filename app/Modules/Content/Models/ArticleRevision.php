<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * A saved version of an article: its texts and choices as they were, for the
 * history panel, diffs and restores.
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $user_id
 * @property array<string, mixed> $snapshot
 * @property string|null $summary
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
#[Fillable(['article_id', 'user_id', 'snapshot', 'summary', 'created_at'])]
final class ArticleRevision extends Model
{
    public const null UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
