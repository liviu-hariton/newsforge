<?php

declare(strict_types=1);

namespace App\Modules\Platform\Install;

use App\Modules\Platform\Jobs\QueueProbe;
use App\Modules\Platform\Scheduler\Heartbeat;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Str;
use Throwable;

/**
 * The install wizard's background work step: is the crontab line in place
 * (the scheduler's heartbeat) and does a queue worker take jobs (a probe job
 * that notes when it ran)? Both need the cache shared between processes.
 */
final readonly class BackgroundWork
{
    public const string PROBE_KEY = 'newsforge:install:queue-probe';

    public function __construct(
        private Heartbeat $heartbeat,
        private Cache $cache,
        private Config $config,
        private Dispatcher $bus,
    ) {}

    public function schedulerRuns(): bool
    {
        return $this->heartbeat->isAlive();
    }

    /** `sync` runs jobs inside the web request: fine to try things, too slow for a newsroom. */
    public function queueConnection(): string
    {
        return $this->config->string('queue.default');
    }

    /**
     * ok: a worker ran the probe; waiting: sent, no answer yet; failed: the queue
     * refused the job; sync: no worker needed or used.
     *
     * @return 'ok'|'waiting'|'failed'|'sync'
     */
    public function queueState(): string
    {
        if ($this->queueConnection() === 'sync') {
            return 'sync';
        }

        $probe = $this->probe();

        if ($probe !== null && $probe['answered']) {
            return 'ok';
        }

        // One probe at a time: a page reload while it waits sends no second job.
        if ($probe === null) {
            $token = Str::random(24);
            $this->cache->put(self::PROBE_KEY, ['token' => $token, 'answered' => false], now()->addDay());

            try {
                $this->bus->dispatch(new QueueProbe($token));
            } catch (Throwable) {
                $this->cache->forget(self::PROBE_KEY);

                return 'failed';
            }
        }

        return 'waiting';
    }

    public function answered(string $token): void
    {
        $probe = $this->probe();

        if ($probe !== null && hash_equals($probe['token'], $token)) {
            $this->cache->put(self::PROBE_KEY, ['token' => $token, 'answered' => true], now()->addDay());
        }
    }

    /** @return array{token: string, answered: bool}|null */
    private function probe(): ?array
    {
        $probe = $this->cache->get(self::PROBE_KEY);

        return is_array($probe) && is_string($probe['token'] ?? null) && is_bool($probe['answered'] ?? null)
            ? ['token' => $probe['token'], 'answered' => $probe['answered']]
            : null;
    }
}
