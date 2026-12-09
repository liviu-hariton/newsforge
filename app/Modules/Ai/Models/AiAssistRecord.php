<?php

declare(strict_types=1);

namespace App\Modules\Ai\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A field AI helped write (AI Act Art. 50 record).
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $field
 * @property string $feature
 * @property string $provider
 * @property string $model
 * @property int|null $reviewed_by
 * @property CarbonImmutable $created_at
 * @property-read User|null $reviewer
 */
#[Fillable(['subject_type', 'subject_id', 'field', 'feature', 'provider', 'model', 'reviewed_by'])]
#[Table(name: 'ai_assists')]
final class AiAssistRecord extends Model
{
    public const null UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected function casts(): array
    {
        return ['subject_id' => 'integer', 'reviewed_by' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
