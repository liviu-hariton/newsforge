<?php

declare(strict_types=1);

namespace App\Modules\Api\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * An address that is told when something happens (a story published,
 * corrected, taken down), with a signed POST.
 *
 * @property int $id
 * @property string $url
 * @property string|null $description
 * @property list<string> $events
 * @property string $secret
 * @property bool $is_active
 * @property int $failures
 * @property CarbonImmutable|null $disabled_at
 * @property CarbonImmutable|null $last_success_at
 * @property CarbonImmutable|null $last_failure_at
 * @property int|null $user_id
 * @property-read User|null $user
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['url', 'description', 'events', 'secret', 'is_active', 'failures', 'disabled_at', 'last_success_at', 'last_failure_at', 'user_id'])]
#[Hidden(['secret'])]
final class WebhookEndpoint extends Model
{
    /** Failed deliveries in a row before the endpoint is switched off. */
    public const int MAX_FAILURES = 15;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<WebhookDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'events' => 'array',
            'secret' => 'encrypted',
            'is_active' => 'boolean',
            'failures' => 'integer',
            'disabled_at' => 'immutable_datetime',
            'last_success_at' => 'immutable_datetime',
            'last_failure_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
