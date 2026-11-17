<?php

declare(strict_types=1);

namespace App\Modules\Live\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * A post went out (or changed) in a live story. Sent on the story's public
 * channel with ids only: open pages fetch the post through the same access
 * decision as the page.
 */
final readonly class LivePostPublished implements ShouldBroadcastNow
{
    public function __construct(public int $articleId, public int $postId) {}

    public function broadcastOn(): Channel
    {
        return new Channel('live.'.$this->articleId);
    }

    public function broadcastAs(): string
    {
        return 'post';
    }
}
