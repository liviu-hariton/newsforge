<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * Where a story stands in its desk's workflow.
 *
 * @property int $article_id
 * @property int $desk_id
 * @property int $stage_id
 * @property int|null $assignee_id
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Desk $desk
 * @property-read Stage|null $stage
 * @property-read User|null $assignee
 */
#[Table('story_workflow')]
#[Fillable(['article_id', 'desk_id', 'stage_id', 'assignee_id'])]
#[WithoutIncrementing]
final class StoryWorkflow extends Model
{
    #[Override]
    protected $primaryKey = 'article_id';

    /** @return BelongsTo<Desk, $this> */
    public function desk(): BelongsTo
    {
        return $this->belongsTo(Desk::class);
    }

    /** @return BelongsTo<Stage, $this> */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
