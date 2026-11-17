<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * What happened to a membership, for the reader's and the newsroom's record.
 *
 * @property int $id
 * @property int $membership_id
 * @property string $type started, renewed, payment_failed, cancelled, cancel_requested, resumed, ended, ended_unpaid, paused_unpaid
 * @property int|null $payment_id
 * @property int|null $user_id
 * @property string|null $note
 * @property CarbonImmutable $created_at
 */
#[Fillable(['membership_id', 'type', 'payment_id', 'user_id', 'note', 'created_at'])]
final class MembershipEvent extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
