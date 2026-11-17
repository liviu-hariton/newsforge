<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use Illuminate\Contracts\Cache\Repository;

/**
 * Counts the search engine's failures across requests (in the shared cache).
 * After `threshold` failures within `window` seconds it opens for `cooldown`
 * seconds: queries skip the engine and go straight to PostgreSQL. The first
 * query after the cooldown tries the engine again.
 */
final readonly class CircuitBreaker
{
    public function __construct(
        private Repository $cache,
        private string $name = 'search',
        private int $threshold = 3,
        private int $window = 60,
        private int $cooldown = 30,
    ) {}

    public function isOpen(): bool
    {
        return $this->cache->has($this->key('open'));
    }

    /** @return bool whether this failure opened the breaker */
    public function failed(): bool
    {
        $failures = $this->cache->increment($this->key('failures'));

        if ($failures === 1) {
            // Start the window on the first failure only.
            $this->cache->put($this->key('failures'), 1, $this->window);
        }

        if (is_int($failures) && $failures >= $this->threshold) {
            $this->cache->put($this->key('open'), true, $this->cooldown);
            $this->cache->forget($this->key('failures'));

            return true;
        }

        return false;
    }

    public function succeeded(): void
    {
        $this->cache->forget($this->key('failures'));
    }

    private function key(string $what): string
    {
        return 'circuit:'.$this->name.':'.$what;
    }
}
