<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One logged step of a story through its workflow: a move, a sign-off, a
 * desk change or an override.
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $from_stage_id
 * @property int|null $to_stage_id
 * @property string $event
 * @property int|null $user_id
 * @property string|null $note
 * @property CarbonImmutable $created_at
 */
#[Table('story_transitions')]
#[Fillable(['article_id', 'from_stage_id', 'to_stage_id', 'event', 'user_id', 'note', 'created_at'])]
final class Transition extends Model
{
    public const null UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Stage, $this> */
    public function to(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'to_stage_id');
    }

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
