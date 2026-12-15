<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $contact_name
 * @property string|null $contact_email
 * @property int|null $seats
 * @property list<string> $email_domains
 * @property list<string> $ip_ranges
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 * @property bool $is_active
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, GroupMember> $members
 * @property-read Collection<int, GroupInvite> $invites
 */
#[Unguarded]
#[Table(name: 'membership_groups')]
final class Group extends Model
{
    /** @return HasMany<GroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class, 'group_id');
    }

    /** @return HasMany<GroupInvite, $this> */
    public function invites(): HasMany
    {
        return $this->hasMany(GroupInvite::class, 'group_id');
    }

    /** Switched on, and today inside its term. */
    public function isCurrent(?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::today(config()->string('app.timezone'));

        return $this->is_active && $this->starts_on->lessThanOrEqualTo($today) && ($this->ends_on === null || $this->ends_on->greaterThanOrEqualTo($today));
    }

    public function hasSeatFor(int $used): bool
    {
        return $this->seats === null || $used < $this->seats;
    }

    protected function casts(): array
    {
        return [
            'email_domains' => 'array',
            'ip_ranges' => 'array',
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
