<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $title
 * @property string|null $language
 * @property bool $speakers
 * @property string $status queued|running|done|failed
 * @property string|null $reason
 * @property string|null $audio_path
 * @property string|null $audio_mime
 * @property int $audio_bytes
 * @property string|null $provider
 * @property string|null $model
 * @property string|null $text
 * @property list<array{start: float, end: float, speaker: string, text: string}>|null $segments
 * @property array<string, string>|null $speaker_names
 * @property CarbonImmutable|null $audio_deleted_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read User|null $user
 */
#[Unguarded]
final class Transcript extends Model
{
    public const string QUEUED = 'queued';

    public const string RUNNING = 'running';

    public const string DONE = 'done';

    public const string FAILED = 'failed';

    public const string DISK = 'local';

    /** Accepted audio and the extension it is kept under. Providers take up to about 25 MB a file. */
    public const array AUDIO = [
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/aac' => 'aac',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/ogg' => 'ogg',
        'audio/webm' => 'webm',
        'audio/flac' => 'flac',
        'video/mp4' => 'mp4',
    ];

    public const int MAX_KB = 25_600;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isWorking(): bool
    {
        return in_array($this->status, [self::QUEUED, self::RUNNING], true);
    }

    public function hasAudio(): bool
    {
        return $this->audio_path !== null && $this->audio_deleted_at === null;
    }

    /** The name shown for a speaker label: the one the reporter gave, else "Speaker A". */
    public function speakerName(string $label): string
    {
        $name = $this->speaker_names[$label] ?? '';

        return $name !== '' ? $name : __('transcripts.speaker', ['label' => $label]);
    }

    protected function casts(): array
    {
        return [
            'speakers' => 'boolean',
            'segments' => 'array',
            'speaker_names' => 'array',
            'audio_deleted_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
