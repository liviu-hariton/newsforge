<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Slugs;

/**
 * Current paths already read in this request (scoped: a fresh one per
 * request or queued job). A front or a list builds dozens of addresses;
 * without it each one is a query. Writes in the registry forget a record's
 * entries.
 */
final class SlugPathCache
{
    /** @var array<string, string|null> "type|id|locale" => path, null when the record has none */
    private array $paths = [];

    public function has(string $type, int $id, string $locale): bool
    {
        return array_key_exists($this->key($type, $id, $locale), $this->paths);
    }

    public function get(string $type, int $id, string $locale): ?string
    {
        return $this->paths[$this->key($type, $id, $locale)] ?? null;
    }

    public function put(string $type, int $id, string $locale, ?string $path): void
    {
        $this->paths[$this->key($type, $id, $locale)] = $path;
    }

    public function forget(string $type, int $id): void
    {
        $prefix = $type.'|'.$id.'|';

        foreach (array_keys($this->paths) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->paths[$key]);
            }
        }
    }

    private function key(string $type, int $id, string $locale): string
    {
        return $type.'|'.$id.'|'.$locale;
    }
}
