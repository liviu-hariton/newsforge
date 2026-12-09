<?php

declare(strict_types=1);

namespace App\Modules\Media\Library;

use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Contracts\MediaImport;
use finfo;
use Illuminate\Http\UploadedFile;

final readonly class ImportedMedia implements MediaImport
{
    /** The upload form's limits: the same images, the same sizes. */
    private const array TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'];

    private const int MAX_BYTES = 40 * 1024 * 1024;

    public function __construct(private UploadMedia $upload) {}

    public function image(string $path, string $name, string $locale, ?string $title = null, ?string $alt = null, ?string $caption = null, ?string $credit = null, ?int $uploadedBy = null): ?int
    {
        $size = @filesize($path);
        $type = is_file($path) ? (string) new finfo(FILEINFO_MIME_TYPE)->file($path) : '';
        $dimensions = @getimagesize($path);

        if ($size === false || $size > self::MAX_BYTES || ! in_array($type, self::TYPES, true) || ! is_array($dimensions)
            || $dimensions[0] < 20 || $dimensions[1] < 20 || $dimensions[0] > 12000 || $dimensions[1] > 12000) {
            return null;
        }

        $item = $this->upload->handle(new UploadedFile($path, $name, $type, null, true), $uploadedBy);
        $text = static fn (?string $value, int $max): ?string => $value !== null && trim(strip_tags($value)) !== '' ? mb_substr(trim(strip_tags($value)), 0, $max) : null;

        if ($text($title, 200) !== null) {
            $item->title = $text($title, 200);
        }

        if ($text($alt, 300) !== null) {
            $item->setTranslation('alt', $locale, $text($alt, 300));
        }

        if ($text($caption, 2000) !== null) {
            $item->setTranslation('caption', $locale, $text($caption, 2000));
        }

        if ($text($credit, 200) !== null) {
            $item->credit = $text($credit, 200);
        }

        $item->save();

        return $item->id;
    }
}
