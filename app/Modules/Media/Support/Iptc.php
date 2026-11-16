<?php

declare(strict_types=1);

namespace App\Modules\Media\Support;

/**
 * Reads the IPTC fields photographers and agencies embed (IIM, APP13): title,
 * caption, credit, byline, copyright, source and keywords. Texts come as
 * UTF-8 or Latin-1; both are returned as UTF-8.
 */
final class Iptc
{
    private const array FIELDS = [
        '2#005' => 'title',
        '2#120' => 'caption',
        '2#110' => 'credit',
        '2#080' => 'byline',
        '2#116' => 'copyright',
        '2#115' => 'source',
        '2#025' => 'keywords',
    ];

    /**
     * @return array<string, string|list<string>> field => text (keywords: a list)
     */
    public static function read(string $path): array
    {
        $info = [];

        if (@getimagesize($path, $info) === false) {
            return [];
        }

        $block = is_array($info) && is_string($info['APP13'] ?? null) ? $info['APP13'] : null;
        $raw = $block === null ? false : iptcparse($block);

        if (! is_array($raw)) {
            return [];
        }

        $fields = [];

        foreach (self::FIELDS as $code => $field) {
            $values = array_values(array_filter(array_map(self::text(...), $raw[$code] ?? []), static fn (string $v): bool => $v !== ''));

            if ($values === []) {
                continue;
            }

            $fields[$field] = $field === 'keywords' ? $values : $values[0];
        }

        return $fields;
    }

    private static function text(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = trim($value);

        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
    }
}
