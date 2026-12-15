<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * A story posted to the fediverse: once per story; withdrawn (a Delete sent) when the story is unpublished.
 *
 * @property int $id
 * @property int $article_id
 * @property string $locale
 * @property CarbonImmutable|null $withdrawn_at
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
#[Table('fediverse_posts')]
final class FediversePost extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['article_id' => 'integer', 'withdrawn_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime'];
    }
}
