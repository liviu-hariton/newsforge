<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $submission_id
 * @property string $path on the private disk
 * @property string $original_name
 * @property string $mime
 * @property int $bytes
 * @property array<string, string|int|float|bool>|null $meta what the file says about itself (camera, time taken, whether it has a location)
 * @property int|null $media_id the copy in the media library
 * @property-read Submission $submission
 */
#[Unguarded]
final class SubmissionFile extends Model
{
    public const array IMAGES = ['image/jpeg', 'image/png', 'image/webp'];

    public const array VIDEOS = ['video/mp4', 'video/quicktime', 'video/webm'];

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function isImage(): bool
    {
        return in_array($this->mime, self::IMAGES, true);
    }

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }
}
