<?php

declare(strict_types=1);

namespace App\Modules\Podcasts\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $podcast_id
 * @property string $guid
 * @property string $title
 * @property string $description plain text show notes
 * @property string $audio_path on the private disk
 * @property string $audio_mime
 * @property int $audio_bytes
 * @property int|null $duration_seconds
 * @property int|null $season
 * @property int|null $number
 * @property string $episode_type full|trailer|bonus
 * @property bool $explicit
 * @property int|null $article_id the story it goes with
 * @property CarbonImmutable|null $published_at null: a draft
 * @property CarbonImmutable $updated_at
 * @property-read Podcast $podcast
 */
#[Unguarded]
#[Table(name: 'podcast_episodes')]
final class Episode extends Model
{
    public const array AUDIO = ['audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/aac' => 'aac'];

    /** @return BelongsTo<Podcast, $this> */
    public function podcast(): BelongsTo
    {
        return $this->belongsTo(Podcast::class);
    }

    public function isLive(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function url(): string
    {
        return url('podcast/'.$this->podcast->slug.'/'.$this->id.'-'.(Str::slug($this->title) ?: 'episod'));
    }

    public function audioUrl(): string
    {
        return url('podcast/'.$this->podcast->slug.'/audio/'.$this->id.'.'.(self::AUDIO[$this->audio_mime] ?? 'mp3'));
    }

    /** 1:02:03 or 12:34 */
    public function duration(): ?string
    {
        if ($this->duration_seconds === null) {
            return null;
        }

        $h = intdiv($this->duration_seconds, 3600);
        $m = intdiv($this->duration_seconds % 3600, 60);
        $s = $this->duration_seconds % 60;

        return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }

    /** @return list<string> */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\n\s*\n/', $this->description) ?: []), static fn (string $p): bool => $p !== ''));
    }

    protected function casts(): array
    {
        return [
            'explicit' => 'boolean',
            'published_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
