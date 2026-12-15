<?php

declare(strict_types=1);

namespace App\Modules\Wire\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $source_id
 * @property string $guid
 * @property string $headline
 * @property string|null $summary
 * @property string $text paragraphs separated by a blank line
 * @property string|null $byline
 * @property string|null $url
 * @property string|null $language
 * @property list<string>|null $subjects IPTC Media Topic codes
 * @property CarbonImmutable|null $published_at
 * @property string $status new|used|dismissed
 * @property int|null $article_id the story rewritten from it
 * @property int|null $handled_by
 * @property CarbonImmutable $created_at
 * @property-read WireSource $source
 */
#[Unguarded]
final class WireItem extends Model
{
    public const string NEW = 'new';

    public const string USED = 'used';

    public const string DISMISSED = 'dismissed';

    /** @return BelongsTo<WireSource, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(WireSource::class, 'source_id');
    }

    /** @return list<string> */
    public function paragraphs(): array
    {
        return array_values(array_filter(explode("\n\n", $this->text), static fn (string $p): bool => trim($p) !== ''));
    }

    protected function casts(): array
    {
        return [
            'subjects' => 'array',
            'published_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
