<?php

declare(strict_types=1);

namespace App\Modules\Comments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $comment_id
 * @property int|null $reader_id
 * @property string $name encrypted
 * @property string $email encrypted
 * @property string $category
 * @property string $explanation
 * @property bool $claims_illegal
 * @property string $status open, actioned, dismissed
 * @property string|null $decision_note
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable|null $notified_at
 * @property string $locale
 * @property CarbonImmutable $created_at
 * @property-read Comment|null $comment
 */
#[Fillable(['comment_id', 'reader_id', 'name', 'email', 'category', 'explanation', 'claims_illegal', 'status', 'decision_note', 'decided_by', 'decided_at', 'notified_at', 'locale'])]
#[Hidden(['name', 'email'])]
final class CommentReport extends Model
{
    /** @return BelongsTo<Comment, $this> */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'email' => 'encrypted', 'claims_illegal' => 'boolean', 'decided_at' => 'immutable_datetime', 'notified_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
