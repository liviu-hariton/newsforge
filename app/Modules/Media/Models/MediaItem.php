<?php

declare(strict_types=1);

namespace App\Modules\Media\Models;

use App\Models\User;
use App\Modules\Media\Support\Ratios;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * One image in the library. The file is its single "file" media; every crop
 * follows the focal point the editor sets.
 *
 * @property int $id
 * @property int|null $folder_id
 * @property int|null $uploaded_by
 * @property string|null $title
 * @property string|null $alt translated
 * @property string|null $caption translated
 * @property string|null $credit
 * @property string|null $copyright
 * @property string|null $source
 * @property CarbonImmutable|null $licence_expires_on
 * @property list<string>|null $keywords
 * @property array<string, mixed>|null $iptc
 * @property array{generator: string|null, signer: string|null, actions: list<string>, ai: bool, bytes: int}|null $credentials what its Content Credentials (C2PA) say
 * @property float $focal_x 0…1 from the left
 * @property float $focal_y 0…1 from the top
 * @property int|null $width
 * @property int|null $height
 * @property string|null $mime_type
 * @property bool $is_private
 * @property bool $is_ai_generated
 * @property-read User|null $uploader
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['folder_id', 'uploaded_by', 'title', 'alt', 'caption', 'credit', 'copyright', 'source', 'licence_expires_on', 'keywords', 'iptc', 'credentials', 'focal_x', 'focal_y', 'width', 'height', 'mime_type', 'is_private', 'is_ai_generated'])]
final class MediaItem extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;

    /** The subject type of its AI records (alt text written with AI). */
    public const string TYPE = 'media';

    public const string COLLECTION = 'file';

    /** Custom property Platform's MediaDisks reads to keep an embargoed item's sizes private. */
    public const string EMBARGOED = 'embargoed';

    /** @var list<string> */
    public array $translatable = ['alt', 'caption'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION)->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->performOnCollections(self::COLLECTION)->format('webp')->quality(70)
            ->focalCropAndResize(240, 240, $this->focalPixel('x'), $this->focalPixel('y'));

        foreach (Ratios::names() as $ratio) {
            foreach (Ratios::widths($ratio, $this->width) as $width) {
                foreach (Ratios::FORMATS as $format) {
                    $this->addMediaConversion(Ratios::conversion($ratio, $width, $format))
                        ->performOnCollections(self::COLLECTION)
                        ->format($format)
                        ->quality($format === 'avif' ? 55 : 75)
                        ->focalCropAndResize($width, Ratios::height($ratio, $width), $this->focalPixel('x'), $this->focalPixel('y'));
                }
            }
        }
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function file(): ?Media
    {
        return $this->getFirstMedia(self::COLLECTION);
    }

    public function licenceExpired(): bool
    {
        return $this->licence_expires_on !== null && $this->licence_expires_on->isPast();
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'licence_expires_on' => 'immutable_date',
            'keywords' => 'array',
            'iptc' => 'array',
            'credentials' => 'array',
            'focal_x' => 'float',
            'focal_y' => 'float',
            'width' => 'integer',
            'height' => 'integer',
            'is_private' => 'boolean',
            'is_ai_generated' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    private function focalPixel(string $axis): ?int
    {
        $size = $axis === 'x' ? $this->width : $this->height;
        $focal = $axis === 'x' ? $this->focal_x : $this->focal_y;

        return $size === null ? null : (int) round($size * $focal);
    }
}
