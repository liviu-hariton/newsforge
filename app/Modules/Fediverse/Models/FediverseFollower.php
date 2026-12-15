<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * An account on another server that follows one edition's account. Only what delivery needs: who, and where to post.
 *
 * @property int $id
 * @property string $locale
 * @property string $actor
 * @property string $inbox
 * @property string|null $shared_inbox
 * @property string|null $follow_id
 */
#[Unguarded]
#[Table('fediverse_followers')]
final class FediverseFollower extends Model
{
    /** Where a post for this follower goes: its server's shared inbox when it has one (one post per server). */
    public function deliveryInbox(): string
    {
        return $this->shared_inbox ?? $this->inbox;
    }
}
