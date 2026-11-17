<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\MembershipView;

/** Whether a reader is a member now, for access, badges and ad-free pages. */
interface Memberships
{
    /** The membership that gives the reader access now, if any. */
    public function activeFor(int $readerId): ?MembershipView;
}
