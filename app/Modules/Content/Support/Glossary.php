<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

/**
 * The newsroom's glossary for translations (Settings → AI › Glossary): one entry a line, the term in one language,
 * " = ", the term in the other ("Consiliul Județean Tulcea = Tulcea County Council"); a term alone on its line is
 * never translated (a name, a brand). Entries apply in both directions.
 */
final class Glossary
{
    public const int MAX_ENTRIES = 500;

    /** @return list<array{0: string, 1: string|null}> [term, counterpart or null to keep as is] */
    public static function parse(string $text): array
    {
        $entries = [];

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = array_map(trim(...), explode('=', $line, 2));
            $entries[] = [$parts[0], isset($parts[1]) && $parts[1] !== '' ? $parts[1] : null];
        }

        return array_slice(array_values(array_filter($entries, static fn (array $entry): bool => $entry[0] !== '')), 0, self::MAX_ENTRIES);
    }

    /**
     * The entries a text uses, as lines for the model ("term = counterpart" or "term (keep as is)").
     *
     * @param  list<array{0: string, 1: string|null}>  $entries
     */
    public static function forText(array $entries, string $text): string
    {
        $text = mb_strtolower($text);
        $lines = [];

        foreach ($entries as [$term, $counterpart]) {
            $found = str_contains($text, mb_strtolower($term)) || ($counterpart !== null && str_contains($text, mb_strtolower($counterpart)));

            if ($found) {
                $lines[] = $counterpart === null ? $term.' (keep as written)' : $term.' = '.$counterpart;
            }
        }

        return implode("\n", $lines);
    }
}
