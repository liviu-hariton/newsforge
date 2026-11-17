<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** A membership was renewed (a renewal payment came in): other modules (invoices, newsletters) follow it. */
final readonly class MembershipRenewed
{
    public function __construct(public int $membershipId, public int $readerId, public ?int $paymentId = null) {}
}
