<?php

declare(strict_types=1);

namespace App\Modules\Planning\Models;

use App\Models\User;
use App\Modules\Planning\Data\ItemFormat;
use App\Modules\Planning\Data\ItemStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $title
 * @property string|null $angle
 * @property int|null $desk_id
 * @property CarbonImmutable|null $day the budget day it is planned for
 * @property CarbonImmutable|null $due_at
 * @property string|null $length e.g. "800 w", "2 min"
 * @property ItemFormat $format
 * @property ItemStatus $status
 * @property string $source staff or reader
 * @property int|null $pitched_by
 * @property int|null $assignee_id
 * @property bool $needs_photo
 * @property int|null $photographer_id
 * @property string|null $photo_note
 * @property int|null $article_id
 * @property int|null $event_id the event it covers (Listings)
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User|null $pitcher
 * @property-read User|null $assignee
 * @property-read User|null $photographer
 */
#[Fillable(['title', 'angle', 'desk_id', 'day', 'due_at', 'length', 'format', 'status', 'source', 'pitched_by', 'assignee_id', 'needs_photo', 'photographer_id', 'photo_note', 'article_id', 'event_id'])]
final class PlanningItem extends Model
{
    /** @return BelongsTo<User, $this> */
    public function pitcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pitched_by');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return BelongsTo<User, $this> */
    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }

    protected function casts(): array
    {
        return [
            'day' => 'immutable_date',
            'due_at' => 'immutable_datetime',
            'format' => ItemFormat::class,
            'status' => ItemStatus::class,
            'needs_photo' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
