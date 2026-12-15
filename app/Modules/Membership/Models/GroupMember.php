<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $group_id
 * @property int $reader_id
 * @property string $via invite|domain
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
#[Table(name: 'membership_group_members')]
final class GroupMember extends Model
{
    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
