<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

/**
 * A minimal ID3v2.3 tag for the start of an MP3: title, artist and a note that the voice is AI-generated, so the file
 * says what it is wherever it ends up (AI Act Art. 50(2): synthetic audio marked in a machine-readable way).
 */
final class Id3
{
    /** @param array<string, string> $notes TXXX description => value */
    public static function tag(string $title, string $artist, array $notes): string
    {
        $frames = self::frame('TIT2', "\x01".self::utf16($title)).self::frame('TPE1', "\x01".self::utf16($artist));

        foreach ($notes as $description => $value) {
            $frames .= self::frame('TXXX', "\x01".self::utf16($description)."\x00\x00".self::utf16($value));
        }

        return 'ID3'."\x03\x00\x00".self::syncsafe(strlen($frames)).$frames;
    }

    private static function frame(string $id, string $data): string
    {
        return $id.pack('N', strlen($data))."\x00\x00".$data;
    }

    /** UTF-16 with a byte-order mark, as ID3v2.3 expects for text outside Latin-1. */
    private static function utf16(string $text): string
    {
        return "\xFF\xFE".mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
    }

    private static function syncsafe(int $size): string
    {
        return chr(($size >> 21) & 0x7F).chr(($size >> 14) & 0x7F).chr(($size >> 7) & 0x7F).chr($size & 0x7F);
    }
}
