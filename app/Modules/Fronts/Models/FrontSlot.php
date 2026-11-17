<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Models;

use App\Modules\Fronts\Data\SlotType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * One section of a front. Settings: count, category_id, topic_id, genre.
 *
 * @property int $id
 * @property int $front_id
 * @property int $position
 * @property SlotType $type
 * @property string|null $title
 * @property array<string, mixed>|null $settings
 * @property array<int, mixed>|null $pinned article ids as stored (JSON), in order
 * @property-read Front $front
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['front_id', 'position', 'type', 'title', 'settings', 'pinned'])]
final class FrontSlot extends Model
{
    /** @return BelongsTo<Front, $this> */
    public function front(): BelongsTo
    {
        return $this->belongsTo(Front::class);
    }

    public function setting(string $key): ?int
    {
        $value = $this->settings[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    public function count(): int
    {
        return max(1, min(24, $this->setting('count') ?? $this->type->defaultCount()));
    }

    /** @return list<int> */
    public function pinnedIds(): array
    {
        return array_values(array_filter(array_map(static fn (mixed $id): ?int => is_numeric($id) ? (int) $id : null, $this->pinned ?? [])));
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => SlotType::class,
            'settings' => 'array',
            'pinned' => 'array',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
