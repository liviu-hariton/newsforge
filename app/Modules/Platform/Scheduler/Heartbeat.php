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

        return is_int($timestamp) ? CarbonImmutable::createFromTimestamp($timestamp, config()->string('app.timezone')) : null;
    }

    public function isAlive(): bool
    {
        $last = $this->last();

        return $last instanceof CarbonImmutable && $last->gte(now()->subMinutes(self::STALE_AFTER_MINUTES));
    }
}
