<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Models;

use App\Modules\Fronts\Data\BannerKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * @property int $id
 * @property string $locale
 * @property BannerKind $kind
 * @property string $text
 * @property string|null $url
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['locale', 'kind', 'text', 'url', 'starts_at', 'ends_at', 'created_by'])]
final class BreakingBanner extends Model
{
    public function isShowing(): bool
    {
        return $this->starts_at->isPast() && $this->ends_at->isFuture();
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'kind' => BannerKind::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
