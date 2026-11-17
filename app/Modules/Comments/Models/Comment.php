<?php

declare(strict_types=1);

namespace App\Modules\Comments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $article_id
 * @property int|null $parent_id
 * @property int|null $reader_id
 * @property int|null $user_id the newsroom's reply
 * @property string $author_name
 * @property string $body
 * @property string $status pending, published, removed, deleted (by its author)
 * @property string|null $held_for
 * @property bool $is_featured
 * @property CarbonImmutable|null $edited_at
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable $created_at
 * @property-read Comment|null $parent
 * @property-read Collection<int, Comment> $replies
 */
#[Fillable(['article_id', 'parent_id', 'reader_id', 'user_id', 'author_name', 'body', 'status', 'held_for', 'is_featured', 'edited_at', 'published_at'])]
final class Comment extends Model
{
    /** @return BelongsTo<Comment, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Comment, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<CommentDecision, $this> */
    public function decisions(): HasMany
    {
        return $this->hasMany(CommentDecision::class);
    }

    public function isStaff(): bool
    {
        return $this->user_id !== null;
    }

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'edited_at' => 'immutable_datetime', 'published_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
