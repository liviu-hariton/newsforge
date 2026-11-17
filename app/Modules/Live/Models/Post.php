<?php

declare(strict_types=1);

namespace App\Modules\Live\Models;

use App\Models\User;
use App\Modules\Live\Data\PostFlag;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $article_id
 * @property int|null $user_id
 * @property string|null $byline overrides the author's name, e.g. "Ioana Marin, la Crișan"
 * @property string|null $headline
 * @property string $body
 * @property PostFlag|null $flag
 * @property bool $is_key
 * @property bool $is_pinned
 * @property CarbonImmutable $published_at
 * @property CarbonImmutable|null $edited_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User|null $user
 */
#[Table('live_posts')]
#[Fillable(['article_id', 'user_id', 'byline', 'headline', 'body', 'flag', 'is_key', 'is_pinned', 'published_at', 'edited_at'])]
final class Post extends Model
{
    use SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'flag' => PostFlag::class,
            'is_key' => 'boolean',
            'is_pinned' => 'boolean',
            'published_at' => 'immutable_datetime',
            'edited_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
