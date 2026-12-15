<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $question
 * @property string|null $name
 * @property string|null $email
 * @property string $locale
 * @property int|null $article_id the story it was asked under
 * @property int|null $reader_id
 * @property string $status new|planned|answered|dismissed
 * @property int|null $planning_item_id
 * @property int|null $answer_article_id
 * @property string|null $note
 * @property int|null $handled_by
 * @property CarbonImmutable|null $answered_at
 * @property CarbonImmutable $created_at
 */
#[Unguarded]
final class ReaderQuestion extends Model
{
    public const array STATUSES = ['new', 'planned', 'answered', 'dismissed'];

    protected function casts(): array
    {
        return [
            'answered_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
