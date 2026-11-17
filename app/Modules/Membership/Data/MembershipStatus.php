<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/**
 * Pending: waiting for its first payment. Active: renews at the end of the
 * period (or ends then, when cancelled to the end). PastDue: the renewal is
 * not paid yet and is being retried. Paused: no renewals until resumed.
 * Cancelled: over.
 */
enum MembershipStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case PastDue = 'past_due';
    case Paused = 'paused';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        $label = __('membership.statuses.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** Whether the reader has a member's access now (a renewal being retried still counts). */
    public function grantsAccess(): bool
    {
        return $this === self::Active || $this === self::PastDue;
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::PastDue => 'warning',
            self::Pending, self::Paused => 'neutral',
            self::Cancelled => 'danger',
        };
    }
}
