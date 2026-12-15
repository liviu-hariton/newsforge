<?php

declare(strict_types=1);

use App\Modules\Media\Actions\UploadMedia;
use App\Modules\Media\Support\ContentCredentials;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A CBOR text string. */
function cbor(string $text): string
{
    return (strlen($text) < 24 ? chr(0x60 + strlen($text)) : "\x78".chr(strlen($text))).$text;
}

/** An organizationName attribute as it sits in a certificate (DER). */
function derOrganisation(string $name): string
{
    return "\x06\x03\x55\x04\x0A\x0C".chr(strlen($name)).$name;
}

/** A manifest store the way cameras and tools write it, reduced to the parts the reader looks at. */
function manifestStore(bool $ai): string
{
    $store = 'jumd'.ContentCredentials::STORE_UUID."\x03c2pa\x00"
        // An ingredient's older manifest, then the active one: only the active one's facts count.
        .'jumd'."c2ma\x00\x11\x00\x10\x80\x00\x00\xAA\x00\x38\x9B\x71".cbor('claim_generator').cbor('Old Tool 1.0').cbor('c2pa.opened')
        .'jumd'."c2ma\x00\x11\x00\x10\x80\x00\x00\xAA\x00\x38\x9B\x71"
        .cbor('claim_generator_info')."\x81\xA2".cbor('name').cbor('Leica FOTOS').cbor('version').cbor('4.2')
        .cbor('actions')."\x82\xA1".cbor('action').cbor('c2pa.created')."\xA1".cbor('action').cbor('c2pa.cropped')
        .($ai ? cbor('digitalSourceType')."\x78\x48".'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia' : '')
        .'c2pa.signature'.derOrganisation('Leica Test CA').derOrganisation('Leica Camera AG');

    return pack('N', 8 + strlen($store)).'jumb'.$store;
}

/** A real JPEG with the store split over two APP11 segments, as long manifests are. */
function jpegWithCredentials(bool $ai = false): UploadedFile
{
    $image = imagecreatetruecolor(600, 400);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    $store = manifestStore($ai);
    $cut = (int) (strlen($store) * 0.9);
    $segment = static fn (int $sequence, string $payload): string => "\xFF\xEB".pack('n', 2 + 2 + 2 + 4 + strlen($payload)).'JP'."\x00\x01".pack('N', $sequence).$payload;
    $file = "\xFF\xD8".$segment(1, substr($store, 0, $cut)).$segment(2, substr($store, 0, 8).substr($store, $cut)).substr($jpeg, 2);
    $path = tempnam(sys_get_temp_dir(), 'c2pa').'.jpg';
    file_put_contents($path, $file);

    return new UploadedFile($path, 'leica.jpg', 'image/jpeg', null, true);
}

beforeEach(function (): void {
    Storage::fake('media');
    Storage::fake('private');
});

it('reads the active manifest of a JPEG, keeps the original byte for byte and shows the facts to editors', function (): void {
    $upload = jpegWithCredentials();
    $bytes = (string) file_get_contents($upload->getRealPath());
    $item = resolve(UploadMedia::class)->handle($upload);

    expect($item->credentials)->toMatchArray(['generator' => 'Leica FOTOS', 'signer' => 'Leica Camera AG', 'actions' => ['c2pa.created', 'c2pa.cropped'], 'ai' => false])
        ->and($item->is_ai_generated)->toBeFalse();

    $original = $item->file();
    expect(Storage::disk($original->disk)->get($original->getPathRelativeToRoot()))->toBe($bytes);

    $this->actingAs(adminUser())->get(route('admin.media.edit', $item))->assertOk()
        ->assertSee(__('media.credentials.title'))->assertSee('Leica Camera AG')->assertSee('Leica FOTOS')
        ->assertSee(__('media.credentials.action_names.cropped'))->assertDontSee('Old Tool');
});

it('marks an image as AI-generated when its credentials say so', function (): void {
    $item = resolve(UploadMedia::class)->handle(jpegWithCredentials(ai: true));

    expect($item->credentials['ai'])->toBeTrue()
        ->and($item->is_ai_generated)->toBeTrue();
});

it('finds the store in a PNG chunk and leaves images without one alone', function (): void {
    $image = imagecreatetruecolor(40, 40);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    $store = manifestStore(false);
    $chunk = pack('N', strlen($store)).'caBX'.$store.pack('N', crc32('caBX'.$store));
    $path = tempnam(sys_get_temp_dir(), 'c2pa').'.png';
    file_put_contents($path, substr($png, 0, -12).$chunk.substr($png, -12));

    expect(ContentCredentials::read($path))->toMatchArray(['signer' => 'Leica Camera AG', 'generator' => 'Leica FOTOS']);

    $plain = tempnam(sys_get_temp_dir(), 'plain').'.png';
    file_put_contents($plain, $png);
    expect(ContentCredentials::read($plain))->toBeNull()
        ->and(resolve(UploadMedia::class)->handle(new UploadedFile($plain, 'plain.png', 'image/png', null, true))->credentials)->toBeNull();
});
