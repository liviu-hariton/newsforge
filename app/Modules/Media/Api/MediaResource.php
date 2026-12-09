<?php

declare(strict_types=1);

namespace App\Modules\Media\Api;

use App\Enums\Permission;
use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Data\MediaData;
use App\Modules\Media\Library\ImportedMedia;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\UploadedFile;

/**
 * Library images: one is read by id (public ones only: an embargoed image has
 * no address until its story is out), and an image is uploaded to place in a
 * story (lead_media_id, or <img data-nf-media="id"> in its body_html). The
 * original is never served; its sizes are made in the background, so a new
 * image's urls fill in a moment later.
 */
final readonly class MediaResource implements ApiResource
{
    public function __construct(private MediaLibrary $media, private ImportedMedia $import, private Editions $editions) {}

    public function spec(): ResourceSpec
    {
        return new ResourceSpec(
            key: 'media',
            fields: [
                Field::make('id', 'integer'),
                Field::make('file', 'file')->writeOnly(required: true)->max(40_960)->rules(['mimetypes:image/jpeg,image/png,image/webp,image/avif,image/gif']),
                Field::make('locale', 'enum')->enum($this->editions->enabled())->writeOnly(),
                Field::make('title', 'string')->writeOnly()->nullable()->max(200)->example('Portul Tulcea'),
                Field::make('alt', 'string')->writable()->nullable()->max(300)->example('Bărci în portul Tulcea, dimineața'),
                Field::make('caption', 'text')->writable()->nullable()->max(2000),
                Field::make('credit', 'string')->writable()->nullable()->max(200)->example('Foto: Ana Popescu'),
                Field::make('url', 'string')->nullable(),
                Field::make('urls', 'object'),
                Field::make('width', 'integer')->nullable(),
                Field::make('height', 'integer')->nullable(),
                Field::make('is_ai_generated', 'boolean'),
            ],
            operations: ['show', 'create'],
            order: 60,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        return new ApiPage([], 0);
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $image = $this->media->find((int) $id, $this->editions->default());

        return $image instanceof MediaData && ! $image->isPrivate ? $this->record($image) : null;
    }

    public function create(array $data, ApiCaller $caller): array
    {
        if (! $caller->permits(Permission::MediaUpload->value)) {
            throw ApiRefusal::forbidden();
        }

        $file = $data['file'] ?? null;
        $locale = is_string($data['locale'] ?? null) ? $data['locale'] : $this->editions->default();
        $text = static fn (string $key): ?string => is_string($data[$key] ?? null) ? $data[$key] : null;
        $id = $file instanceof UploadedFile && $file->getRealPath() !== false
            ? $this->import->image($file->getRealPath(), $file->getClientOriginalName(), $locale, $text('title'), $text('alt'), $text('caption'), $text('credit'), $caller->user->id)
            : null;
        $image = $id === null ? null : $this->media->find($id, $locale);

        if (! $image instanceof MediaData) {
            throw new ApiRefusal('not_an_image', 422);
        }

        return $this->record($image);
    }

    public function update(string $id, array $data, ApiCaller $caller): ?array
    {
        throw new ApiRefusal('not_allowed', 405);
    }

    /** @return array<string, mixed> */
    private function record(MediaData $image): array
    {
        return [
            'id' => $image->id,
            'alt' => $image->alt,
            'caption' => $image->caption,
            'credit' => $image->credit,
            'url' => $image->isPrivate ? null : ($image->fallbacks['wide'] ?? $image->fallbacks['card'] ?? (array_first($image->fallbacks) ?? null)),
            'urls' => $image->isPrivate ? [] : $image->fallbacks,
            'width' => $image->width,
            'height' => $image->height,
            'is_ai_generated' => $image->isAiGenerated,
        ];
    }
}
