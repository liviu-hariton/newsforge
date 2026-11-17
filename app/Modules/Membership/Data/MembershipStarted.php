<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** A membership started (its first payment came in): other modules (invoices, newsletters) follow it. */
final readonly class MembershipStarted
{
    public function __construct(public int $membershipId, public int $readerId, public ?int $paymentId = null) {}
}
