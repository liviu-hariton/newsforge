<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Copies a form's per-edition texts onto a translatable term and sets each
 * edition's slug segment: the one typed, or one made from the name.
 */
final class Translations
{
    /**
     * @param  array<string, mixed>  $data  field => [locale => value]
     * @param  list<string>  $fields
     */
    public static function fill(Model $term, array $data, array $fields, string $nameField): void
    {
        foreach ($fields as $field) {
            $values = $data[$field] ?? [];

            if (! is_array($values)) {
                continue;
            }

            foreach ($values as $locale => $value) {
                if (method_exists($term, 'setTranslation') && method_exists($term, 'forgetTranslation')) {
                    is_string($value) && $value !== '' ? $term->setTranslation($field, (string) $locale, $value) : $term->forgetTranslation($field, (string) $locale);
                }
            }
        }

        $names = $data[$nameField] ?? [];
        $slugs = $data['slug'] ?? [];

        foreach (is_array($names) ? $names : [] as $locale => $name) {
            if (! is_string($name) || $name === '' || ! method_exists($term, 'setTranslation') || ! method_exists($term, 'getTranslation')) {
                continue;
            }

            $typed = is_array($slugs) && is_string($slugs[$locale] ?? null) && $slugs[$locale] !== '' ? $slugs[$locale] : null;
            $current = $term->getTranslation('slug', (string) $locale, false);
            $term->setTranslation('slug', (string) $locale, Str::slug($typed ?? (is_string($current) && $current !== '' ? $current : $name)));
        }
    }
}
