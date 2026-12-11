<?php

declare(strict_types=1);

namespace App\Modules\Platform\Scheduler;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Is `php artisan schedule:run` running every minute? The most common
 * mistake on a new install is a missing crontab line; the dashboard and the
 * installer warn when the last beat is older than five minutes.
 */
final readonly class Heartbeat
{
    public const string KEY = 'newsforge:scheduler:heartbeat';

    public const int STALE_AFTER_MINUTES = 5;

    public function __construct(private Cache $cache) {}

    public function beat(): void
    {
        $this->cache->forever(self::KEY, now()->getTimestamp());
    }

    public function last(): ?CarbonImmutable
    {
        $timestamp = $this->cache->get(self::KEY);

        // Redis keeps a number unserialized and hands it back as a string ("1765412345"): accept both.
        return is_int($timestamp) || (is_string($timestamp) && ctype_digit($timestamp))
            ? CarbonImmutable::createFromTimestamp((int) $timestamp, config()->string('app.timezone'))
            : null;
    }

    /**
     * The folder the crontab line should name: a release folder ("…/releases/6")
     * is replaced by the next deploy, so a deployed install names "…/current".
     */
    public static function appPath(): string
    {
        $base = base_path();
        $current = dirname($base, 2).'/current';

        return preg_match('#/releases/[^/]+$#', $base) === 1 && is_dir($current) ? $current : $base;
    }

    public function isAlive(): bool
    {
        $last = $this->last();

        return $last instanceof CarbonImmutable && $last->gte(now()->subMinutes(self::STALE_AFTER_MINUTES));
    }
}
