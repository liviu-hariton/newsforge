<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * An activity another server posted to an inbox, kept as received after its signature was checked, handled once.
 *
 * @property int $id
 * @property string $activity_hash
 * @property string $locale
 * @property string $type
 * @property string $actor
 * @property array<string, mixed> $payload
 * @property CarbonImmutable|null $processed_at
 */
#[Unguarded]
#[Table('fediverse_inbox')]
final class FediverseActivity extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'array', 'processed_at' => 'immutable_datetime'];
    }
}
