<?php

declare(strict_types=1);

namespace App\Modules\Planning\Support;

use App\Modules\Planning\Actions\SaveItem;
use App\Modules\Planning\Contracts\Pitches;
use App\Modules\Planning\Data\ItemFormat;
use App\Modules\Planning\Models\PlanningItem;
use Illuminate\Support\Str;

final readonly class BoardPitches implements Pitches
{
    public function __construct(private SaveItem $save) {}

    public function pitch(string $title, ?string $angle, string $source, int $userId): int
    {
        return $this->save->handle(new PlanningItem, [
            'title' => Str::limit($title, 290, '…'),
            'angle' => $angle,
            'desk_id' => null,
            'day' => null,
            'due_at' => null,
            'length' => null,
            'format' => ItemFormat::Text->value,
            'needs_photo' => false,
            'photo_note' => null,
            'source' => $source,
        ], $userId)->id;
    }

    public function url(int $id): string
    {
        return route('admin.planning.edit', $id);
    }
}
