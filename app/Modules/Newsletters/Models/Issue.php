<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $list_id
 * @property string $subject
 * @property string|null $preheader
 * @property string|null $intro
 * @property list<int> $article_ids
 * @property string $status draft, scheduled, sending, sent
 * @property bool $is_digest
 * @property CarbonImmutable|null $scheduled_at
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $sent_at
 * @property int $recipients
 * @property int $delivered
 * @property int $failed
 * @property int|null $created_by
 * @property CarbonImmutable $created_at
 * @property-read NewsletterList $list
 */
#[Fillable(['list_id', 'subject', 'preheader', 'intro', 'article_ids', 'status', 'is_digest', 'scheduled_at', 'started_at', 'sent_at', 'recipients', 'delivered', 'failed', 'created_by'])]
#[Table(name: 'newsletter_issues')]
final class Issue extends Model
{
    /** @return BelongsTo<NewsletterList, $this> */
    public function list(): BelongsTo
    {
        return $this->belongsTo(NewsletterList::class, 'list_id');
    }

    protected function casts(): array
    {
        return ['article_ids' => 'array', 'is_digest' => 'boolean', 'scheduled_at' => 'immutable_datetime', 'started_at' => 'immutable_datetime', 'sent_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }
}
