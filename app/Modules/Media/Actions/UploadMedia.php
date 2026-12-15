<?php

declare(strict_types=1);

namespace App\Modules\Media\Actions;

use App\Modules\Media\Models\MediaItem;
use App\Modules\Media\Support\ContentCredentials;
use App\Modules\Media\Support\Iptc;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\MediaDisks;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Adds an image to the library. The caption, credit, copyright, source and
 * keywords the photographer embedded (IPTC) fill the record; what its Content
 * Credentials (C2PA) say is noted, and an image they call AI-made is marked
 * as AI-generated. The original is kept byte for byte, manifest included. The original
 * stays on the private disk (it keeps EXIF and GPS data); only the sizes,
 * re-encoded without metadata, are public, and an embargoed image's sizes
 * stay private until it is released.
 */
final readonly class UploadMedia
{
    public function __construct(private ConnectionInterface $db, private MediaDisks $disks, private Editions $editions) {}

    public function handle(UploadedFile $file, ?int $uploadedBy = null, bool $private = false, ?int $folderId = null): MediaItem
    {
        $path = (string) $file->getRealPath();
        $iptc = Iptc::read($path);
        $credentials = ContentCredentials::read($path);
        $size = @getimagesize($path);
        $text = static fn (string $field): ?string => is_string($iptc[$field] ?? null) ? mb_substr($iptc[$field], 0, 200) : null;
        $locale = $this->editions->default();
        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        return $this->db->transaction(function () use ($file, $uploadedBy, $private, $folderId, $iptc, $credentials, $size, $text, $locale, $name): MediaItem {
            $caption = is_string($iptc['caption'] ?? null) ? $iptc['caption'] : null;
            $keywords = is_array($iptc['keywords'] ?? null) ? $iptc['keywords'] : null;

            $item = MediaItem::query()->create([
                'folder_id' => $folderId,
                'uploaded_by' => $uploadedBy,
                'title' => $text('title') ?? Str::limit($name, 200, ''),
                'caption' => $caption === null ? null : [$locale => $caption],
                'credit' => $text('credit') ?? $text('byline'),
                'copyright' => $text('copyright'),
                'source' => $text('source'),
                'keywords' => $keywords,
                'iptc' => $iptc === [] ? null : $iptc,
                'credentials' => $credentials,
                'is_ai_generated' => $credentials['ai'] ?? false,
                'width' => is_array($size) ? $size[0] : null,
                'height' => is_array($size) ? $size[1] : null,
                'mime_type' => $file->getMimeType(),
                'is_private' => $private,
            ]);

            $item->addMedia($file)
                ->usingName($name)
                ->usingFileName(self::safeFileName($name, (string) $file->getMimeType()))
                ->withCustomProperties([MediaItem::EMBARGOED => $private])
                ->storingConversionsOnDisk($this->disks->conversionsDisk($private))
                ->toMediaCollection(MediaItem::COLLECTION, $this->disks->privateDisk());

            return $item;
        });
    }

    /**
     * A slug of the original name and the extension of the detected type: an
     * image that is also valid HTML, named x.html, is never served as a page.
     */
    public static function safeFileName(string $name, string $mimeType): string
    {
        $extension = match ($mimeType) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            'image/gif' => 'gif',
            default => 'jpg',
        };
        $slug = Str::slug($name);

        return ($slug !== '' ? mb_substr($slug, 0, 80) : 'imagine').'.'.$extension;
    }
}
