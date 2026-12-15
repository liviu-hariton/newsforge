<?php

declare(strict_types=1);

namespace App\Modules\Push\Models;

use App\Modules\Push\Data\PushTarget;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $endpoint_hash
 * @property string $endpoint
 * @property string $p256dh
 * @property string $auth
 * @property int|null $reader_id
 * @property string $locale
 * @property bool $breaking
 * @property bool $follows
 * @property CarbonImmutable|null $last_sent_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Unguarded]
final class PushSubscription extends Model
{
    public function target(): PushTarget
    {
        return new PushTarget($this->id, $this->endpoint, $this->p256dh, $this->auth);
    }

    protected function casts(): array
    {
        return [
            'breaking' => 'boolean',
            'follows' => 'boolean',
            'last_sent_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
