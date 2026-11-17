<?php

declare(strict_types=1);

namespace App\Modules\Comments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A moderation decision (DSA Art. 17 and 24).
 *
 * @property int $id
 * @property int|null $comment_id
 * @property int|null $reader_id
 * @property string $action published, removed, restored, held, featured, unfeatured, refused
 * @property string|null $ground terms, illegal
 * @property string|null $category
 * @property string|null $explanation
 * @property bool $automated
 * @property string $source own, notice
 * @property int|null $report_id
 * @property int|null $user_id
 * @property CarbonImmutable|null $notified_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['comment_id', 'reader_id', 'action', 'ground', 'category', 'explanation', 'automated', 'source', 'report_id', 'user_id', 'notified_at', 'created_at'])]
final class CommentDecision extends Model
{
    public const null UPDATED_AT = null;

    /** Why a comment can be removed: the categories of the community rules and of illegal content. */
    public const array CATEGORIES = ['spam', 'harassment', 'hate', 'off_topic', 'misinformation', 'personal_data', 'illegal'];

    protected function casts(): array
    {
        return ['automated' => 'boolean', 'notified_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
