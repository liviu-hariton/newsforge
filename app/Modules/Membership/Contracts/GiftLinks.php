<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\GiftAllowance;

/**
 * Members share members-only stories (PLAN › Reader revenue): a link opens
 * one story in full, for a month, a limited number of times. Each member
 * sends a limited number of links a month.
 */
interface GiftLinks
{
    /** Null when the reader may not send gift links (no membership, or the newsroom switched them off). */
    public function allowance(int $readerId): ?GiftAllowance;

    /** The link's token for this story: the one already sent while it still works, else a new one if the allowance has room. */
    public function give(int $readerId, int $articleId): ?string;

    /** The token the reader already sent for this story, while it still works. */
    public function sent(int $readerId, int $articleId): ?string;

    /** Whether the token opens this story now; counts the open. */
    public function open(string $token, int $articleId): bool;
}
