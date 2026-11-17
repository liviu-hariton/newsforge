<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\PlanInterval;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reader's membership. The price and period are copied from the plan when
 * it starts, so a later change to the plan never changes what a member pays
 * without telling them.
 *
 * @property int $id
 * @property string|null $number
 * @property int $plan_id
 * @property int $reader_id
 * @property MembershipStatus $status
 * @property string $currency
 * @property int $amount minor units
 * @property PlanInterval $interval
 * @property int $interval_count
 * @property string $locale
 * @property int|null $card_id
 * @property bool $auto_renew the reader agreed to automatic renewals on a saved card
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $current_period_end
 * @property bool $cancel_at_period_end
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $paused_at
 * @property int $failed_attempts
 * @property CarbonImmutable|null $next_attempt_at
 * @property string|null $last_failure
 * @property array<string, string>|null $billing who the invoice is made out to (a company), as given when joining
 * @property int|null $prompt_id the prompt the reader followed here
 * @property CarbonImmutable $created_at
 * @property-read Plan $plan
 */
#[Fillable(['number', 'plan_id', 'reader_id', 'status', 'currency', 'amount', 'interval', 'interval_count', 'locale', 'card_id', 'auto_renew', 'started_at', 'current_period_end', 'cancel_at_period_end', 'cancelled_at', 'paused_at', 'failed_attempts', 'next_attempt_at', 'last_failure', 'billing', 'prompt_id'])]
final class Membership extends Model
{
    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<MembershipEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(MembershipEvent::class);
    }

    public function money(): Money
    {
        return Money::ofMinor($this->amount, $this->currency);
    }

    public function record(string $type, ?int $paymentId = null, ?string $note = null, ?int $userId = null): void
    {
        $this->events()->create(['type' => $type, 'payment_id' => $paymentId, 'note' => $note, 'user_id' => $userId, 'created_at' => now()]);
    }

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'interval' => PlanInterval::class,
            'auto_renew' => 'boolean',
            'billing' => 'array',
            'cancel_at_period_end' => 'boolean',
            'started_at' => 'immutable_datetime',
            'current_period_end' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'paused_at' => 'immutable_datetime',
            'next_attempt_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
