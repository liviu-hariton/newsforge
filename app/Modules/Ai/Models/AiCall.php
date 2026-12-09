<?php

declare(strict_types=1);

namespace App\Modules\Ai\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One call through the gate, metadata only: never the prompt or the answer.
 *
 * @property int $id
 * @property string $feature
 * @property string|null $provider
 * @property string|null $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int|null $cost millionths of the price table's currency
 * @property int $milliseconds
 * @property string $outcome ok | refused | failed
 * @property string|null $reason
 * @property bool $bench a try from the test bench
 * @property int|null $user_id
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
#[Fillable(['feature', 'provider', 'model', 'input_tokens', 'output_tokens', 'cost', 'milliseconds', 'outcome', 'reason', 'bench', 'user_id'])]
final class AiCall extends Model
{
    public const null UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['input_tokens' => 'integer', 'output_tokens' => 'integer', 'cost' => 'integer', 'milliseconds' => 'integer', 'bench' => 'boolean', 'created_at' => 'immutable_datetime'];
    }
}
