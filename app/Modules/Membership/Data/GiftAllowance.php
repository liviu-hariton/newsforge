<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** How many gift links a member may still send this month. */
final readonly class GiftAllowance
{
    public function __construct(public int $limit, public int $used) {}

    public function remaining(): int
    {
        return max(0, $this->limit - $this->used);
    }
}
