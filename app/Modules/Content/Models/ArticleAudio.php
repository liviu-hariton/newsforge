<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $article_id
 * @property string|null $text_hash
 * @property string $status queued|running|done|failed
 * @property string|null $reason
 * @property string|null $path
 * @property string|null $mime
 * @property int $bytes
 * @property int $chars
 * @property string|null $provider
 * @property string|null $model
 * @property string|null $voice
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table('article_audio')]
#[Unguarded]
final class ArticleAudio extends Model
{
    public const string DISK = 'local';

    public const string DONE = 'done';

    public const string FAILED = 'failed';

    /** Whether this audio speaks the story as it reads now. */
    public function matches(string $hash): bool
    {
        return $this->status === self::DONE && $this->path !== null && $this->text_hash === $hash;
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
