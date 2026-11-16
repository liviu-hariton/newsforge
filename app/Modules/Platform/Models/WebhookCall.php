<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\IncomingWebhook;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A webhook exactly as it arrived, and what came of it.
 *
 * @property int $id
 * @property DriverFamily $family
 * @property string $driver
 * @property array<string, string> $headers
 * @property array<string, mixed> $query
 * @property string $body
 * @property CarbonImmutable $received_at
 * @property CarbonImmutable|null $processed_at
 * @property bool|null $accepted
 * @property string|null $reference
 * @property string|null $message
 * @property int $attempts
 */
#[Fillable(['family', 'driver', 'headers', 'query', 'body', 'received_at', 'processed_at', 'accepted', 'reference', 'message', 'attempts'])]
#[WithoutTimestamps]
final class WebhookCall extends Model
{
    public function toIncoming(): IncomingWebhook
    {
        return new IncomingWebhook($this->id, $this->family, $this->driver, $this->headers, $this->body, $this->query, $this->received_at);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'family' => DriverFamily::class,
            'headers' => 'array',
            'query' => 'array',
            'received_at' => 'immutable_datetime',
            'processed_at' => 'immutable_datetime',
            'accepted' => 'boolean',
        ];
    }
}
