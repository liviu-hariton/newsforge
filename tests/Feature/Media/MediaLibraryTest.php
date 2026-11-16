<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Media\Contracts\MediaUsage;
use App\Modules\Media\Contracts\MediaUsages;
use App\Modules\Media\Models\MediaItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A JPEG with the IPTC fields an agency photo carries.
 */
function photoWithIptc(int $width = 1800, int $height = 1200): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 110, 100));
    $path = tempnam(sys_get_temp_dir(), 'nf').'.jpg';
    imagejpeg($image, $path, 80);

    $tag = static fn (int $record, string $value): string => chr(0x1C).chr(2).chr($record).pack('n', strlen($value)).$value;
    $iptc = $tag(5, 'Inundatii Tulcea').$tag(120, 'Apele Dunării au acoperit faleza din Tulcea.').$tag(110, 'Foto: Ana Popescu / Gazeta Deltei').$tag(116, '© Gazeta Deltei').$tag(25, 'Dunăre').$tag(25, 'inundații');
    file_put_contents($path, iptcembed($iptc, $path));

    return new UploadedFile($path, 'inundatii-tulcea.jpg', 'image/jpeg', null, true);
}

beforeEach(function (): void {
    Storage::fake('media');
    Storage::fake('private');
});

it('uploads an image with the caption, credit and rights it carries, keeps the original private and cuts every crop as AVIF and WebP', function (): void {
    $this->actingAs(adminUser(SystemRole::Photographer))
        ->post(route('admin.media.store'), ['files' => [photoWithIptc()]])
        ->assertRedirect(route('admin.media.index'))
        ->assertSessionHas('status', 'O imagine a fost adăugată.');

    $item = MediaItem::query()->sole();
    $data = resolve(MediaLibrary::class)->find($item->id);

    expect($item->caption)->toBe('Apele Dunării au acoperit faleza din Tulcea.')
        ->and($item->credit)->toBe('Foto: Ana Popescu / Gazeta Deltei')
        ->and($item->copyright)->toBe('© Gazeta Deltei')
        ->and($item->keywords)->toBe(['Dunăre', 'inundații'])
        ->and([$item->width, $item->height])->toBe([1800, 1200])
        ->and($data?->has('wide'))->toBeTrue()
        ->and($data?->sources['wide'][0]->type)->toBe('image/avif')
        ->and($data?->sources['wide'][1]->srcset)->toContain('640w')->toContain('1600w')
        ->and($data?->sources['square'][1]->srcset)->toContain('400w')
        ->and($item->file()?->disk)->toBe('private')
        ->and($item->file()?->conversions_disk)->toBe('media')
        ->and(Storage::disk('media')->allFiles())->not->toContain($item->file()?->getPathRelativeToRoot());

    $card = Storage::disk('media')->path($item->file()?->getPathRelativeToRoot('card-800-webp') ?? '');
    expect(getimagesize($card) ?: [])->toMatchArray([0 => 800, 1 => 533]);
});

it('keeps an embargoed image off the public disk until it is published', function (): void {
    $item = resolve(UploadMedia::class)->handle(photoWithIptc(900, 600), private: true);
    $library = resolve(MediaLibrary::class);

    expect($item->file()?->disk)->toBe('private')
        ->and($item->file()?->conversions_disk)->toBe('private')
        ->and($library->find($item->id)?->sources)->toBe([])
        ->and($library->privateAmong([$item->id]))->toBe([$item->id]);

    // Staff still see it, through the admin.
    $this->actingAs(adminUser())->get(route('admin.media.preview', [$item, 'thumb']))->assertOk()->assertHeader('Content-Type', 'image/webp');

    $library->publish($item->id);

    expect($item->refresh()->is_private)->toBeFalse()
        ->and($item->file()?->disk)->toBe('private')
        ->and($item->file()?->conversions_disk)->toBe('media')
        ->and(Storage::disk('media')->allFiles())->not->toBeEmpty()
        ->and($library->find($item->id)?->has('wide'))->toBeTrue();
});

it('saves the metadata and the focal point, and refuses to delete an image still in use', function (): void {
    $item = resolve(UploadMedia::class)->handle(photoWithIptc(900, 600));

    $this->actingAs(adminUser())->put(route('admin.media.update', $item), [
        'alt' => ['ro' => 'Faleza din Tulcea sub apă'], 'caption' => ['ro' => 'Faleza, sâmbătă dimineață.'], 'credit' => 'Ana Popescu',
        'focal_x' => '0.25', 'focal_y' => '0.4', 'licence_expires_on' => '2026-01-31', 'is_ai_generated' => '1',
    ])->assertRedirect(route('admin.media.edit', $item));

    $item->refresh();
    expect($item->alt)->toBe('Faleza din Tulcea sub apă')->and($item->focal_x)->toBe(0.25)->and($item->licenceExpired())->toBeTrue()
        ->and(resolve(MediaLibrary::class)->find($item->id)?->isAiGenerated)->toBeTrue();

    $usage = new class implements MediaUsage
    {
        public function usedBy(int $mediaId): array
        {
            return [['label' => 'Inundațiile din Tulcea', 'url' => null]];
        }
    };
    app()->instance($usage::class, $usage);
    resolve(MediaUsages::class)->register($usage::class);

    $this->get(route('admin.media.edit', $item))->assertSee('Inundațiile din Tulcea');
    $this->delete(route('admin.media.destroy', $item))->assertSessionHasErrors(['media' => 'Imaginea e folosită într-un loc. Scoate-o de acolo înainte s-o ștergi.']);
    expect(MediaItem::query()->count())->toBe(1);
});

it('lists and finds images, and lets uploaders change only their own', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $mine = resolve(UploadMedia::class)->handle(photoWithIptc(400, 300), uploadedBy: $reporter->id);
    $other = resolve(UploadMedia::class)->handle(photoWithIptc(400, 300));
    $other->update(['title' => 'Portul Sulina']);

    $this->actingAs($reporter)->get(route('admin.media.index', ['q' => 'sulina']))->assertOk()->assertSee('Portul Sulina')->assertDontSee('Inundatii Tulcea');
    $this->getJson(route('admin.media.picker', ['q' => 'Ana Popescu']))->assertOk()->assertJsonCount(2);
    $this->put(route('admin.media.update', $other), ['focal_x' => '0.5', 'focal_y' => '0.5'])->assertForbidden();
    $this->put(route('admin.media.update', $mine), ['focal_x' => '0.5', 'focal_y' => '0.5'])->assertRedirect();

    $this->actingAs(adminUser(SystemRole::Moderator))->get(route('admin.media.index'))->assertForbidden();
});

it('refuses files that are not images', function (): void {
    $this->actingAs(adminUser())->post(route('admin.media.store'), ['files' => [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')]])
        ->assertSessionHasErrors('files.0');
});
