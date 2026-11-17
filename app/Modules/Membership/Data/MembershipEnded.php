<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** A membership ended (cancelled, unpaid or expired): other modules (invoices, newsletters) follow it. */
final readonly class MembershipEnded
{
    public function __construct(public int $membershipId, public int $readerId, public ?int $paymentId = null) {}
}
