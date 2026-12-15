<?php

declare(strict_types=1);

namespace App\Modules\Wire\Readers;

use Carbon\CarbonImmutable;
use SimpleXMLElement;
use Throwable;

/**
 * Helpers the readers share: safe XML, HTML to plain paragraphs, dates.
 */
final class Text
{
    public const int MAX_ITEMS = 200;

    /** Parses XML with no network, no DOCTYPE and no entity declarations. */
    public static function xml(string $body): SimpleXMLElement
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', substr($body, 0, 65536)) === 1) {
            throw new UnreadableFeed('doctype');
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $xml instanceof SimpleXMLElement) {
            throw new UnreadableFeed('xml');
        }

        return $xml;
    }

    /** HTML or plain text to plain paragraphs, separated by a blank line. */
    public static function paragraphs(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $text = (string) preg_replace('~<(script|style|iframe|object)\b[^>]*>.*?</\1>~is', '', $html);
        $text = (string) preg_replace('~<\s*br\s*/?>~i', "\n", $text);
        $text = (string) preg_replace('~</\s*(p|div|h[1-6]|li|blockquote|tr)\s*>~i', "\n\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $paragraphs = array_filter(array_map(static fn (string $p): string => trim((string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $p)), preg_split('/\n\s*\n/', $text) ?: []), static fn (string $p): bool => $p !== '');

        return mb_substr(implode("\n\n", $paragraphs), 0, 100_000);
    }

    /** One line of text: tags removed, spaces collapsed, cut to $max characters. */
    public static function line(?string $value, int $max = 300): ?string
    {
        if ($value === null) {
            return null;
        }

        $line = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $line === '' ? null : mb_substr($line, 0, $max);
    }

    /** A web address to link to: http or https only, never javascript: or data:. */
    public static function url(?string $value): ?string
    {
        $url = self::line($value, 2048);

        return $url !== null && preg_match('~^https?://[^\s]+$~i', $url) === 1 ? $url : null;
    }

    public static function date(?string $value): ?CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim($value))->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * IPTC Media Topic codes in qcodes or URIs: medtop:20000574, http://cv.iptc.org/newscodes/mediatopic/20000574.
     *
     * @param  list<string>  $values
     * @return list<string>
     */
    public static function mediaTopics(array $values): array
    {
        $codes = [];

        foreach ($values as $value) {
            if (preg_match('~(?:medtop:|/mediatopic/)(\d{8})\b~', $value, $match) === 1) {
                $codes[] = $match[1];
            }
        }

        return array_values(array_unique($codes));
    }
}
