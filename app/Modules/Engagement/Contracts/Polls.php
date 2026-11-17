<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Contracts;

use App\Modules\Engagement\Data\PollView;

interface Polls
{
    /** The poll as this reader (or an anonymous visitor) sees it; null when it does not exist. */
    public function view(int $pollId, ?int $readerId): ?PollView;
}
