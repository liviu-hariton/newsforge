<?php

declare(strict_types=1);

namespace App\Modules\Media\Actions;

use App\Models\User;
use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Ai\Data\AiImage;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Media\Ai\AltText;
use App\Modules\Media\Models\MediaItem;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Proposes an image's alt text in each edition from the picture itself. The picture sent is the original when it is
 * small enough, else its 1024-pixel wide version. A field kept and saved with the token is recorded as AI-assisted.
 */
final readonly class SuggestAltText
{
    /** Providers take pictures up to about 5 MB. */
    public const int MAX_BYTES = 4_500_000;

    public const array TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function __construct(private Assistant $assistant, private AiDisclosures $disclosures, private AltText $feature) {}

    /**
     * @param  list<string>  $locales
     * @return array{proposals: array<string, string>, token: string, demo: bool}
     *
     * @throws AiUnavailable
     */
    public function handle(MediaItem $item, array $locales, User $user): array
    {
        $file = $item->file();

        if (! $file instanceof Media) {
            throw new AiUnavailable('empty');
        }

        $image = $this->image($file) ?? throw new AiUnavailable('image');
        $caption = $item->getTranslation('caption', $locales[0] ?? 'ro', false);
        $answer = $this->assistant->ask(AltText::KEY, $this->feature->forImage($image, $locales, [
            'caption' => is_string($caption) ? $caption : '',
            'title' => $item->title ?? '',
        ]), $user->id);
        $proposals = AltText::proposals($answer, $locales);

        if ($proposals === []) {
            throw new AiUnavailable('empty');
        }

        $fields = array_map(static fn (string $locale): string => 'alt_'.$locale, $locales);

        return [
            'proposals' => $proposals,
            'token' => $this->disclosures->token(AltText::KEY, MediaItem::TYPE, $item->id, $fields, $answer, $user->id),
            'demo' => $answer->demo,
        ];
    }

    private function image(Media $file): ?AiImage
    {
        $disk = Storage::disk($file->disk);

        if (in_array($file->mime_type, self::TYPES, true) && $file->size <= self::MAX_BYTES) {
            $bytes = $disk->get($file->getPathRelativeToRoot());

            return is_string($bytes) ? new AiImage($bytes, (string) $file->mime_type) : null;
        }

        foreach (['wide-1024-webp', 'wide-640-webp'] as $conversion) {
            if ($file->hasGeneratedConversion($conversion)) {
                $bytes = Storage::disk($file->conversions_disk ?? $file->disk)->get($file->getPathRelativeToRoot($conversion));

                return is_string($bytes) ? new AiImage($bytes, 'image/webp') : null;
            }
        }

        return null;
    }
}
