<?php

declare(strict_types=1);

namespace App\Modules\Media\Library;

use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Data\ImageSource;
use App\Modules\Media\Data\MediaData;
use App\Modules\Media\Models\MediaItem;
use App\Modules\Media\Support\Ratios;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\MediaDisks;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final readonly class EloquentMediaLibrary implements MediaLibrary
{
    public function __construct(private Editions $editions, private MediaDisks $disks) {}

    public function find(int $id, ?string $locale = null): ?MediaData
    {
        return $this->many([$id], $locale)[$id] ?? null;
    }

    public function many(array $ids, ?string $locale = null): array
    {
        if ($ids === []) {
            return [];
        }

        $locale ??= $this->editions->current();
        $found = [];

        foreach (MediaItem::query()->with('media')->whereKey(array_values(array_unique($ids)))->get() as $item) {
            $found[$item->id] = $this->data($item, $locale);
        }

        return $found;
    }

    public function publish(int $id): void
    {
        $item = MediaItem::query()->find($id);

        if ($item === null || ! $item->is_private) {
            return;
        }

        $file = $item->file();

        if ($file instanceof Media) {
            $this->disks->move($file, $this->disks->publicDisk());
        }

        $item->forceFill(['is_private' => false])->save();
    }

    public function privateAmong(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values(MediaItem::query()->whereKey($ids)->where('is_private', true)->pluck('id')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all());
    }

    private function data(MediaItem $item, string $locale): MediaData
    {
        $default = $this->editions->default();
        $text = static function (string $field) use ($item, $locale, $default): ?string {
            $value = $item->getTranslation($field, $locale, false) ?: $item->getTranslation($field, $default, false);

            return is_string($value) && $value !== '' ? $value : null;
        };

        $file = $item->file();
        $sources = [];
        $fallbacks = [];

        if ($file instanceof Media && ! $item->is_private) {
            foreach (Ratios::names() as $ratio) {
                $widths = Ratios::widths($ratio, $item->width);

                foreach (Ratios::FORMATS as $format) {
                    $set = [];

                    foreach ($widths as $width) {
                        $name = Ratios::conversion($ratio, $width, $format);

                        if ($file->hasGeneratedConversion($name)) {
                            $set[] = $file->getUrl($name).' '.$width.'w';
                        }
                    }

                    if ($set !== []) {
                        $sources[$ratio][] = new ImageSource('image/'.$format, implode(', ', $set));
                    }
                }

                $middle = $widths[intdiv(count($widths), 2)] ?? null;

                if ($middle !== null && $file->hasGeneratedConversion(Ratios::conversion($ratio, $middle, 'webp'))) {
                    $fallbacks[$ratio] = $file->getUrl(Ratios::conversion($ratio, $middle, 'webp'));
                }
            }
        }

        return new MediaData(
            id: $item->id,
            alt: $text('alt'),
            caption: $text('caption'),
            credit: $item->credit,
            copyright: $item->copyright,
            width: $item->width,
            height: $item->height,
            isPrivate: $item->is_private,
            isAiGenerated: $item->is_ai_generated,
            sources: $sources,
            fallbacks: $fallbacks,
            originalUrl: $file instanceof Media && ! $item->is_private ? $file->getUrl() : null,
            thumbUrl: $file instanceof Media && ! $item->is_private && $file->hasGeneratedConversion('thumb') ? $file->getUrl('thumb') : null,
        );
    }
}
