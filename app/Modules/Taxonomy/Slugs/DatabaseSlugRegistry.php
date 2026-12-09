<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Slugs;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Taxonomy\Data\SlugTaken;
use App\Modules\Taxonomy\Models\Slug;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Database\ConnectionInterface;

final readonly class DatabaseSlugRegistry implements SlugRegistry
{
    public function __construct(
        private ConnectionInterface $db,
        private Config $config,
        private Editions $editions,
        private UrlGenerator $url,
        private SlugPathCache $cache,
    ) {}

    public function redirect(string $type, int $id, string $locale, string $path): bool
    {
        $path = $this->normalise($path);

        if ($path === '' || mb_strlen($path) > 500 || ($this->isReserved($path) && ! str_contains($path, '/'))) {
            return false;
        }

        $this->cache->forget($type, $id);

        return $this->db->transaction(static function () use ($type, $id, $locale, $path): bool {
            $existing = Slug::query()->where('locale', $locale)->whereRaw('path = ?::citext', [$path])->lockForUpdate()->first();

            if ($existing !== null) {
                return $existing->sluggable_type === $type && $existing->sluggable_id === $id;
            }

            Slug::query()->create(['locale' => $locale, 'path' => $path, 'sluggable_type' => $type, 'sluggable_id' => $id, 'is_current' => false]);

            return true;
        });
    }

    public function claim(string $type, int $id, string $locale, string $path, bool $underReserved = false): void
    {
        $this->cache->forget($type, $id);

        $path = $this->normalise($path);

        if ($path === '' || ($this->isReserved($path) && (! $underReserved || ! str_contains($path, '/')))) {
            throw new SlugTaken($path, reserved: true);
        }

        $this->db->transaction(function () use ($type, $id, $locale, $path): void {
            $existing = Slug::query()->where('locale', $locale)->whereRaw('path = ?::citext', [$path])->lockForUpdate()->first();
            $mine = $existing !== null && $existing->sluggable_type === $type && $existing->sluggable_id === $id;

            if ($existing !== null && ! $mine) {
                if ($existing->is_current) {
                    throw new SlugTaken($path);
                }

                // An old address of another record: the new owner takes it over.
                $existing->delete();
            }

            Slug::query()->where('sluggable_type', $type)->where('sluggable_id', $id)->where('locale', $locale)
                ->where('is_current', true)->whereRaw('path <> ?::citext', [$path])->update(['is_current' => false]);

            if ($mine) {
                $existing->update(['is_current' => true, 'path' => $path]);

                return;
            }

            Slug::query()->create(['locale' => $locale, 'path' => $path, 'sluggable_type' => $type, 'sluggable_id' => $id, 'is_current' => true]);
        });
    }

    public function isAvailable(string $locale, string $path, ?string $type = null, ?int $id = null): bool
    {
        $path = $this->normalise($path);

        if ($path === '' || $this->isReserved($path)) {
            return false;
        }

        $owner = Slug::query()->where('locale', $locale)->whereRaw('path = ?::citext', [$path])->where('is_current', true)->first();

        return $owner === null || ($owner->sluggable_type === $type && $owner->sluggable_id === $id);
    }

    public function resolve(string $locale, string $path): ?SlugMatch
    {
        $row = Slug::query()->where('locale', $locale)->whereRaw('path = ?::citext', [$this->normalise($path)])->first();

        if ($row === null) {
            return null;
        }

        $current = $row->is_current ? $row->path : $this->currentPath($row->sluggable_type, $row->sluggable_id, $locale);

        return new SlugMatch($row->sluggable_type, $row->sluggable_id, $locale, $row->path, $row->is_current, $current);
    }

    public function currentPath(string $type, int $id, string $locale): ?string
    {
        if ($this->cache->has($type, $id, $locale)) {
            return $this->cache->get($type, $id, $locale);
        }

        $path = Slug::query()->where('sluggable_type', $type)->where('sluggable_id', $id)->where('locale', $locale)->where('is_current', true)->value('path');
        $path = is_string($path) ? $path : null;
        $this->cache->put($type, $id, $locale, $path);

        return $path;
    }

    public function prime(string $type, array $ids, string $locale): void
    {
        $missing = array_values(array_unique(array_filter($ids, fn (int $id): bool => ! $this->cache->has($type, $id, $locale))));

        if ($missing === []) {
            return;
        }

        $found = Slug::query()->where('sluggable_type', $type)->whereIn('sluggable_id', $missing)->where('locale', $locale)->where('is_current', true)->pluck('path', 'sluggable_id')->all();

        foreach ($missing as $id) {
            $this->cache->put($type, $id, $locale, is_string($found[$id] ?? null) ? $found[$id] : null);
        }
    }

    public function url(string $type, int $id, string $locale): ?string
    {
        $path = $this->currentPath($type, $id, $locale);

        return $path === null ? null : $this->url->to($this->editions->prefix($locale).'/'.$path);
    }

    public function lastUrl(string $type, int $id, string $locale): ?string
    {
        $path = Slug::query()->where('sluggable_type', $type)->where('sluggable_id', $id)->where('locale', $locale)
            ->orderByDesc('is_current')->latest('updated_at')->orderByDesc('id')->value('path');

        return is_string($path) ? $this->url->to($this->editions->prefix($locale).'/'.$path) : null;
    }

    public function urls(string $type, int $id): array
    {
        $urls = [];

        foreach (Slug::query()->where('sluggable_type', $type)->where('sluggable_id', $id)->where('is_current', true)->get() as $slug) {
            if ($this->editions->isEnabled($slug->locale)) {
                $urls[$slug->locale] = $this->url->to($this->editions->prefix($slug->locale).'/'.$slug->path);
            }
        }

        $order = array_flip($this->editions->enabled());
        uksort($urls, static fn (string $a, string $b): int => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

        return $urls;
    }

    public function retire(string $type, int $id): void
    {
        $this->cache->forget($type, $id);

        Slug::query()->where('sluggable_type', $type)->where('sluggable_id', $id)->update(['is_current' => false]);
    }

    public function normalise(string $path): string
    {
        $path = mb_strtolower(trim($path));
        $path = (string) preg_replace('~/+~', '/', $path);

        return trim($path, '/');
    }

    /**
     * Reserved first segments (admin, api, feeds, sitemaps…) and the codes of
     * every interface language, which prefix the editions.
     */
    private function isReserved(string $path): bool
    {
        $first = explode('/', $path)[0];
        $reserved = array_merge(
            (array) $this->config->get('newsforge.reserved_paths', []),
            (array) $this->config->get('newsforge.editions.locales', []),
        );

        return in_array($first, $reserved, true) || str_starts_with($first, '.') || str_contains($first, '.');
    }
}
