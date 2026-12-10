<?php

declare(strict_types=1);

namespace App\Modules\Platform\Preflight;

use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Redis\Factory as Redis;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Migrations\Migrator;
use Throwable;

/**
 * Is this installation fit to serve readers? Each check names what to
 * change when it fails. Run by `app:preflight`, which the deploy recipe calls
 * after every release (failures stop a production deploy).
 */
final readonly class Preflight
{
    private const array PHP_EXTENSIONS = ['bcmath', 'curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_pgsql', 'simplexml', 'sodium', 'zip'];

    private const array POSTGRES_EXTENSIONS = ['citext', 'ltree', 'pg_trgm', 'unaccent'];

    public function __construct(
        private Application $app,
        private Config $config,
        private ConnectionInterface $db,
        private Redis $redis,
        private Migrator $migrator,
        private Editions $editions,
    ) {}

    /**
     * @return list<Check>
     */
    public function run(): array
    {
        return [...$this->application(), ...$this->services(), ...$this->database(), ...$this->server()];
    }

    /**
     * @return list<Check>
     */
    private function application(): array
    {
        return [
            Check::fail('APP_ENV is production', $this->app->environment('production'), 'set APP_ENV=production'),
            Check::fail('APP_DEBUG is off', ! $this->config->get('app.debug'), 'set APP_DEBUG=false: debug pages leak data'),
            Check::fail('APP_KEY is set', filled($this->config->get('app.key')), 'php artisan key:generate'),
            Check::fail('APP_URL is https', str_starts_with($this->string('app.url'), 'https://'), 'the newsroom is served over TLS only'),
            Check::fail('Two-factor authentication is required for staff', (bool) $this->config->get('newsforge.admin.two_factor_required'), 'ADMIN_TWO_FACTOR_REQUIRED=true'),
            Check::fail('Session cookies are secure', (bool) $this->config->get('session.secure'), 'SESSION_SECURE_COOKIE=true'),
            $this->locale(),
            Check::warn('Log level is not debug', $this->logLevelQuiet(), 'LOG_LEVEL=warning (debug logs may hold personal data)'),
            Check::warn('Mail goes out', ! in_array($this->string('mail.default'), ['log', 'array'], true), 'MAIL_MAILER=smtp (or ses, postmark, …): sign-in, invitation and reader emails need it'),
        ];
    }

    /** The app's locale is the main edition's language (Romanian until the editions are set), so mail and the admin speak it. */
    private function locale(): Check
    {
        $main = rescue(fn (): string => $this->editions->default(), 'ro', report: false);

        return Check::warn(
            sprintf('The default and fallback locale are the main edition’s language (%s)', $main),
            $this->string('app.locale') === $main && $this->string('app.fallback_locale') === $main,
            sprintf('APP_LOCALE=%1$s and APP_FALLBACK_LOCALE=%1$s', $main),
        );
    }

    /**
     * @return list<Check>
     */
    private function services(): array
    {
        try {
            $this->redis->connection()->command('ping');
            $redis = true;
        } catch (Throwable) {
            $redis = false;
        }

        return [
            Check::fail('Redis answers', $redis, 'check REDIS_HOST, REDIS_PORT and REDIS_PASSWORD'),
            Check::fail('Queue is Redis (Horizon)', $this->string('queue.default') === 'redis', 'QUEUE_CONNECTION=redis'),
            Check::fail('Cache is Redis', $this->string('cache.default') === 'redis', 'CACHE_STORE=redis'),
            Check::fail('Sessions are in Redis', $this->string('session.driver') === 'redis', 'SESSION_DRIVER=redis'),
            Check::fail('Broadcasting through Reverb', $this->string('broadcasting.default') === 'reverb' && filled($this->config->get('broadcasting.connections.reverb.key')), 'BROADCAST_CONNECTION=reverb and REVERB_APP_*'),
        ];
    }

    /**
     * @return list<Check>
     */
    private function database(): array
    {
        try {
            $raw = $this->db->scalar('SHOW server_version_num');
            $version = is_numeric($raw) ? (int) $raw : 0;
            $extensions = [];
            foreach ($this->db->select('SELECT extname FROM pg_extension') as $row) {
                if (is_object($row) && isset($row->extname) && is_string($row->extname)) {
                    $extensions[] = $row->extname;
                }
            }

            $ran = $this->migrator->getRepository()->repositoryExists() ? $this->migrator->getRepository()->getRan() : [];
            $files = $this->migrator->getMigrationFiles([$this->app->databasePath('migrations'), ...$this->migrator->paths()]);
            $pending = count(array_diff(array_keys($files), $ran));
        } catch (Throwable $throwable) {
            return [Check::fail('Database answers', false, $throwable->getMessage())];
        }

        $missing = array_values(array_diff(self::POSTGRES_EXTENSIONS, $extensions));

        return [
            Check::fail('PostgreSQL 16 or newer', $version >= 160000, 'found '.intdiv($version, 10000)),
            Check::fail('PostgreSQL extensions', $missing === [], 'missing: '.implode(', ', $missing).' (CREATE EXTENSION as the database owner)'),
            Check::fail('Migrations are up to date', $pending === 0, $pending.' pending: php artisan migrate --force'),
        ];
    }

    /**
     * PHP itself needs no check: Composer's platform check refuses to boot below 8.5.
     *
     * @return list<Check>
     */
    private function server(): array
    {
        $missing = array_values(array_filter(self::PHP_EXTENSIONS, static fn (string $extension): bool => ! extension_loaded($extension)));

        return [
            Check::fail('PHP extensions', $missing === [], 'missing: '.implode(', ', $missing)),
            Check::fail('storage/ is writable', is_writable($this->app->storagePath('app')) && is_writable($this->app->storagePath('logs')), 'give the PHP user write access to storage/'),
            Check::warn('Configuration is cached', $this->app->configurationIsCached(), 'php artisan optimize (the deploy does this)'),
        ];
    }

    private function logLevelQuiet(): bool
    {
        $default = $this->string('logging.default');
        $channels = $default === 'stack' ? (array) $this->config->get('logging.channels.stack.channels') : [$default];

        return array_all($channels, fn (mixed $channel): bool => is_string($channel) && $this->config->get(sprintf('logging.channels.%s.level', $channel), 'debug') !== 'debug');
    }

    private function string(string $key): string
    {
        $value = $this->config->get($key);

        return is_string($value) ? $value : '';
    }
}
