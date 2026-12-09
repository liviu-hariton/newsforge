<?php

declare(strict_types=1);

namespace App\Modules\Import\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * One thing read from the source, waiting to become a Newsforge record.
 *
 * @property int $id
 * @property int $import_id
 * @property string $kind author, category, tag, attachment, post, page
 * @property string $source_id
 * @property array<string, mixed> $payload
 * @property CarbonImmutable|null $done_at
 */
#[Fillable(['import_id', 'kind', 'source_id', 'payload', 'done_at'])]
#[WithoutTimestamps]
final class ImportItem extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return ['payload' => 'array', 'done_at' => 'immutable_datetime'];
    }
}
