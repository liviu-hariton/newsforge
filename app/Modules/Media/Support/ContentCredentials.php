<?php

declare(strict_types=1);

namespace App\Modules\Media\Support;

/**
 * Finds the Content Credentials (C2PA manifest store) a camera, an editing tool or an agency embedded in an image,
 * and reads a few plain facts from it for the editors: the tool that made the last claim, who signed it, the
 * recorded actions and whether a generative AI was involved. It does not check the signature: that needs the full
 * certificate chain and trust list (a C2PA validator); the facts are shown as what the file says.
 *
 * Where the manifest store sits: JPEG in APP11 segments (JUMBF, "JP"), PNG in a caBX chunk, WebP in a C2PA chunk,
 * AVIF/HEIF in a uuid box. The store is a JUMBF superbox labelled c2pa; its last manifest is the active one.
 */
final class ContentCredentials
{
    /** The JUMBF description type of a C2PA manifest store: "c2pa" + 0011-0010-8000-00AA00389B71. */
    public const string STORE_UUID = "c2pa\x00\x11\x00\x10\x80\x00\x00\xAA\x00\x38\x9B\x71";

    /** The standard actions (C2PA 2.x), as they appear in an actions assertion. */
    public const array ACTIONS = [
        'c2pa.created', 'c2pa.opened', 'c2pa.placed', 'c2pa.edited', 'c2pa.edited.metadata', 'c2pa.cropped', 'c2pa.resized',
        'c2pa.color_adjustments', 'c2pa.filtered', 'c2pa.drawing', 'c2pa.orientation', 'c2pa.published', 'c2pa.transcoded',
        'c2pa.converted', 'c2pa.repackaged', 'c2pa.watermarked', 'c2pa.removed', 'c2pa.redacted', 'c2pa.unknown',
    ];

    /** Larger stores are not read: they would only be ingredients' thumbnails. */
    public const int MAX_BYTES = 16_777_216;

    /**
     * @return array{generator: string|null, signer: string|null, actions: list<string>, ai: bool, bytes: int}|null
     */
    public static function read(string $path): ?array
    {
        $data = @file_get_contents($path, false, null, 0, self::MAX_BYTES);

        if (! is_string($data) || $data === '') {
            return null;
        }

        $store = str_starts_with($data, "\xFF\xD8") ? self::fromJpeg($data) : $data;

        if ($store === null || ($at = strpos($store, self::STORE_UUID)) === false) {
            return null;
        }

        $store = substr($store, max(0, $at - 16));
        $active = self::activeManifest($store);

        return [
            'generator' => self::generator($active),
            'signer' => self::signer($active),
            'actions' => self::actions($active),
            'ai' => preg_match('/(composite)?withTrainedAlgorithmicMedia|trainedAlgorithmicMedia/i', $store) === 1,
            'bytes' => strlen($store),
        ];
    }

    /** The JUMBF bytes of a JPEG's APP11 segments, joined in order (each continuation repeats the 8-byte box header). */
    private static function fromJpeg(string $data): ?string
    {
        $offset = 2;
        $length = strlen($data);
        $parts = [];

        while ($offset + 4 <= $length && $data[$offset] === "\xFF") {
            $marker = ord($data[$offset + 1]);

            if ($marker === 0xDA || $marker === 0xD9) {
                break;
            }

            $size = unpack('n', substr($data, $offset + 2, 2));
            $size = is_array($size) && is_int($size[1]) ? $size[1] : 0;

            if ($size < 2) {
                break;
            }

            if ($marker === 0xEB && substr($data, $offset + 4, 2) === 'JP') {
                $instance = substr($data, $offset + 6, 2);
                $sequence = unpack('N', substr($data, $offset + 8, 4));
                $payload = substr($data, $offset + 12, $size - 10);
                $sequence = is_array($sequence) && is_int($sequence[1]) ? $sequence[1] : 0;
                $parts[$instance][$sequence] = $sequence > 1 ? substr($payload, 8) : $payload;
            }

            $offset += 2 + $size;
        }

        foreach ($parts as $segments) {
            ksort($segments);
            $joined = implode('', $segments);

            if (str_contains($joined, self::STORE_UUID)) {
                return $joined;
            }
        }

        return null;
    }

    /** The last manifest superbox in the store (the active manifest); the whole store when it cannot be told apart. */
    private static function activeManifest(string $store): string
    {
        $last = false;
        $offset = 0;

        // Every manifest's description box carries the C2PA manifest type: 63 32 6D 61 ("c2ma") + the C2PA suffix.
        while (($found = strpos($store, "c2ma\x00\x11\x00\x10\x80\x00\x00\xAA\x00\x38\x9B\x71", $offset)) !== false) {
            $last = $found;
            $offset = $found + 1;
        }

        return $last === false ? $store : substr($store, $last);
    }

    private static function generator(string $manifest): ?string
    {
        // claim_generator_info (claims v2) holds a map with "name"; claim_generator (v1) a text.
        foreach (['claim_generator_info', 'claim_generator'] as $key) {
            $at = strpos($manifest, self::cborText($key));

            if ($at === false) {
                continue;
            }

            $after = substr($manifest, $at + strlen(self::cborText($key)), 512);

            if ($key === 'claim_generator_info' && ($name = strpos($after, self::cborText('name'))) !== false) {
                $after = substr($after, $name + 5);
            }

            $text = self::readCborText($after);

            if ($text !== null && $text !== '') {
                return mb_substr($text, 0, 200);
            }
        }

        return null;
    }

    /** The organisation of the signing certificate's subject (the second organizationName in the leaf: issuer, then subject). */
    private static function signer(string $manifest): ?string
    {
        $at = strpos($manifest, 'c2pa.signature');
        $signature = $at === false ? $manifest : substr($manifest, $at);
        preg_match_all('/\x06\x03\x55\x04\x0A[\x0C\x13\x14]([\x01-\x7F])/', $signature, $matches, PREG_OFFSET_CAPTURE);
        $names = [];

        foreach ($matches[1] as [$lengthByte, $offset]) {
            $value = substr($signature, $offset + 1, ord($lengthByte));

            if (mb_check_encoding($value, 'UTF-8') && trim($value) !== '') {
                $names[] = trim($value);
            }

            if (count($names) === 2) {
                break;
            }
        }

        return $names === [] ? null : mb_substr($names[count($names) - 1], 0, 200);
    }

    /** @return list<string> the C2PA actions recorded in the active manifest, as c2pa.created, c2pa.edited… in order */
    private static function actions(string $manifest): array
    {
        $found = [];

        foreach (self::ACTIONS as $action) {
            $at = strpos($manifest, self::cborText($action));

            if ($at !== false) {
                $found[$action] = $at;
            }
        }

        asort($found);

        return array_keys($found);
    }

    /** A CBOR text string as it is encoded (short strings only). */
    private static function cborText(string $text): string
    {
        $length = strlen($text);

        return ($length < 24 ? chr(0x60 + $length) : "\x78".chr(min($length, 255))).$text;
    }

    private static function readCborText(string $bytes): ?string
    {
        if ($bytes === '') {
            return null;
        }

        $head = ord($bytes[0]);

        return match (true) {
            $head >= 0x60 && $head <= 0x77 => substr($bytes, 1, $head - 0x60),
            $head === 0x78 && strlen($bytes) > 1 => substr($bytes, 2, ord($bytes[1])),
            $head === 0x79 && strlen($bytes) > 2 => substr($bytes, 3, (ord($bytes[1]) << 8) | ord($bytes[2])),
            default => null,
        };
    }
}
