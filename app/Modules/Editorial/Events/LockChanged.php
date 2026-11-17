<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * The editing lock of a story changed hands. Sent on the story's presence
 * channel; the payload carries ids and the holder's name only, never text.
 */
final class LockChanged implements ShouldBroadcastNow
{
    use InteractsWithSockets;

    public function __construct(
        public readonly int $articleId,
        public readonly ?int $holderId,
        public readonly ?string $holderName,
        public readonly ?int $takenFromId = null,
    ) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel('story.'.$this->articleId);
    }

    public function broadcastAs(): string
    {
        return 'lock.changed';
    }
}
