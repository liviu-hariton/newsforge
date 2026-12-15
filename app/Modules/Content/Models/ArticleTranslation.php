<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $article_id
 * @property int|null $source_id
 * @property int|null $requested_by
 * @property string $status queued|running|done|failed
 * @property string|null $reason
 * @property string|null $provider
 * @property string|null $model
 * @property string|null $token
 * @property int $missing
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Article $article
 */
#[Unguarded]
#[Hidden(['token'])]
final class ArticleTranslation extends Model
{
    public const string QUEUED = 'queued';

    public const string RUNNING = 'running';

    public const string DONE = 'done';

    public const string FAILED = 'failed';

    /** How long a translated draft can wait for its first review and still be recorded under Art. 50. */
    public const int REVIEW_DAYS = 30;

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function isWorking(): bool
    {
        return in_array($this->status, [self::QUEUED, self::RUNNING], true);
    }

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
