<?php

declare(strict_types=1);

namespace App\Modules\Live\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * @property int $article_id
 * @property string|null $summary "what we know so far", one point per line
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $ended_at
 * @property string|null $wrapup_url where readers go when the coverage ends
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('live_coverages')]
#[Fillable(['article_id', 'summary', 'started_at', 'ended_at', 'wrapup_url'])]
#[WithoutIncrementing]
final class Coverage extends Model
{
    #[Override]
    protected $primaryKey = 'article_id';

    public function isLive(): bool
    {
        return $this->started_at !== null && $this->ended_at === null;
    }

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime', 'ended_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
