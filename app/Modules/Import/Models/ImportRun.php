<?php

declare(strict_types=1);

namespace App\Modules\Import\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * One run of the WordPress importer: where it reads from, how far it got, and
 * what it brought in.
 *
 * @property int $id
 * @property string $source wxr, rest
 * @property string|null $site
 * @property string|null $file
 * @property string $locale
 * @property array<string, bool> $options comments, media, redirects, drafts, pages
 * @property string $status queued, running, done, failed, cancelled
 * @property string $stage read, terms, content, done
 * @property array<string, mixed>|null $cursor
 * @property int $total
 * @property int $processed
 * @property array<string, int> $counts
 * @property list<string> $warnings
 * @property string|null $error
 * @property int|null $user_id
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $created_at
 */
#[Table('imports')]
#[Fillable(['source', 'site', 'file', 'locale', 'options', 'status', 'stage', 'cursor', 'total', 'processed', 'counts', 'warnings', 'error', 'user_id', 'started_at', 'finished_at'])]
final class ImportRun extends Model
{
    public const array COUNTS = ['authors', 'categories', 'posts', 'pages', 'media', 'comments', 'redirects', 'skipped'];

    private const int WARNINGS = 200;

    /** @return HasMany<ImportItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ImportItem::class, 'import_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['queued', 'running'], true);
    }

    public function count(string $key, int $by = 1): void
    {
        $counts = $this->counts;
        $counts[$key] = ($counts[$key] ?? 0) + $by;
        $this->counts = $counts;
    }

    /** Keeps the latest warnings only: a big site's import must not grow without end. */
    public function warn(string $warning): void
    {
        $this->warnings = array_slice([...$this->warnings, mb_substr($warning, 0, 300)], -self::WARNINGS);
    }

    public function option(string $key): bool
    {
        return (bool) ($this->options[$key] ?? false);
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'cursor' => 'array',
            'counts' => 'array',
            'warnings' => 'array',
            'total' => 'integer',
            'processed' => 'integer',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
