<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $article_id
 * @property string $headline_a
 * @property string $headline_b
 * @property int $views_a
 * @property int $views_b
 * @property int $clicks_a
 * @property int $clicks_b
 * @property int|null $started_by
 * @property CarbonImmutable|null $ended_at
 * @property string|null $kept
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
final class HeadlineTest extends Model
{
    public function rate(string $variant): ?float
    {
        $views = $variant === 'a' ? $this->views_a : $this->views_b;

        return $views > 0 ? ($variant === 'a' ? $this->clicks_a : $this->clicks_b) / $views : null;
    }

    protected function casts(): array
    {
        return [
            'views_a' => 'integer', 'views_b' => 'integer', 'clicks_a' => 'integer', 'clicks_b' => 'integer',
            'ended_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime',
        ];
    }
}
