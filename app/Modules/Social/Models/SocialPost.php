<?php

declare(strict_types=1);

namespace App\Modules\Social\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $article_id
 * @property string $network
 * @property string $status
 * @property string $text
 * @property string|null $remote_id
 * @property string|null $remote_url
 * @property string|null $error
 * @property int|null $user_id
 * @property CarbonImmutable|null $posted_at
 * @property CarbonImmutable|null $removed_at
 */
#[Unguarded]
#[Table('social_posts')]
final class SocialPost extends Model
{
    public const string QUEUED = 'queued';

    public const string POSTED = 'posted';

    public const string FAILED = 'failed';

    public const string REMOVED = 'removed';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['article_id' => 'integer', 'user_id' => 'integer', 'posted_at' => 'immutable_datetime', 'removed_at' => 'immutable_datetime'];
    }
}
