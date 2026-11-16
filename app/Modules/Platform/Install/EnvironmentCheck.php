<?php

declare(strict_types=1);

namespace App\Modules\Platform\Install;

use App\Modules\Platform\Preflight\Check;
use App\Modules\Platform\Scheduler\Heartbeat;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Redis\Factory as Redis;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Can this server run Newsforge (PLAN › Environment check)? The same checks
 * run in the install wizard's first step and in `php artisan newsforge:check`.
 * A failing `fail` check blocks the install; a `warn` can be acknowledged.
 */
final readonly class EnvironmentCheck
{
    private const array REQUIRED_EXTENSIONS = ['bcmath', 'ctype', 'curl', 'dom', 'exif', 'fileinfo', 'intl', 'mbstring', 'openssl', 'pdo_pgsql', 'simplexml', 'sodium', 'tokenizer', 'xml', 'zip'];

    private const array POSTGRES_EXTENSIONS = ['citext', 'ltree', 'pg_trgm', 'unaccent'];

    public function __construct(
        private Application $app,
        private ConnectionInterface $db,
        private Redis $redis,
        private Heartbeat $heartbeat,
    ) {}

    /**
     * @return array<string, list<Check>> checks by area
     */
    public function run(): array
    {
        return [
            'php' => $this->php(),
            'files' => $this->files(),
            'database' => $this->database(),
            'services' => $this->services(),
        ];
    }

    public function blocks(): bool
    {
        foreach ($this->run() as $checks) {
            foreach ($checks as $check) {
                if (! $check->ok && $check->level->value === 'fail') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * PHP itself needs no check: Composer's platform check refuses to boot below 8.5.
     *
     * @return list<Check>
     */
    private function php(): array
    {
        $missing = array_values(array_filter(self::REQUIRED_EXTENSIONS, static fn (string $extension): bool => ! extension_loaded($extension)));
        $images = extension_loaded('imagick') || (extension_loaded('gd') && function_exists('imagewebp'));

        return [
            Check::fail($this->t('php_extensions'), $missing === [], $this->t('missing', ['items' => implode(', ', $missing)])),
            Check::fail($this->t('php_images'), $images, $this->t('php_images_hint')),
            Check::fail($this->t('php_proc_open'), function_exists('proc_open') && ! $this->disabled('proc_open'), $this->t('php_proc_open_hint')),
            Check::warn($this->t('php_memory'), $this->bytes(ini_get('memory_limit')) >= 256 * 1024 * 1024 || ini_get('memory_limit') === '-1', $this->t('php_memory_hint', ['value' => ini_get('memory_limit')])),
            Check::warn($this->t('php_uploads'), min($this->bytes((string) ini_get('upload_max_filesize')), $this->bytes((string) ini_get('post_max_size'))) >= 32 * 1024 * 1024, $this->t('php_uploads_hint')),
            Check::warn($this->t('php_opcache'), extension_loaded('Zend OPcache') && (bool) ini_get('opcache.enable'), $this->t('php_opcache_hint')),
            Check::warn($this->t('php_pcntl'), extension_loaded('pcntl'), $this->t('php_pcntl_hint')),
        ];
    }

    /**
     * @return list<Check>
     */
    private function files(): array
    {
        $free = @disk_free_space($this->app->storagePath());

        return [
            Check::fail($this->t('storage_writable'), is_writable($this->app->storagePath()) && is_writable($this->app->bootstrapPath('cache')), $this->t('storage_writable_hint')),
            Check::fail($this->t('assets_built'), is_file($this->app->publicPath('build/manifest.json')), $this->t('assets_built_hint')),
            Check::warn($this->t('disk_space'), $free === false || $free >= 1024 ** 3, $this->t('disk_space_hint')),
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
            $encoding = $this->db->scalar('SHOW server_encoding');
            $available = [];

            foreach ($this->db->select('SELECT name FROM pg_available_extensions') as $row) {
                if (is_object($row) && isset($row->name) && is_string($row->name)) {
                    $available[] = $row->name;
                }
            }
        } catch (Throwable $throwable) {
            return [Check::fail($this->t('db_connects'), false, $throwable->getMessage())];
        }

        $missing = array_values(array_diff(self::POSTGRES_EXTENSIONS, $available));

        return [
            Check::fail($this->t('db_connects'), true, ''),
            Check::fail($this->t('db_version'), $version >= 160000, $this->t('db_version_hint', ['version' => (string) intdiv($version, 10000)])),
            Check::fail($this->t('db_encoding'), $encoding === 'UTF8', $this->t('db_encoding_hint')),
            Check::fail($this->t('db_extensions'), $missing === [], $this->t('missing', ['items' => implode(', ', $missing)])),
        ];
    }

    /**
     * @return list<Check>
     */
    private function services(): array
    {
        try {
            $this->redis->connection()->command('ping');
            $redis = true;
            $policy = $this->redis->connection()->command('config', ['get', 'maxmemory-policy']);
            $current = is_array($policy) ? end($policy) : null;
            $evicts = is_string($current) && str_starts_with($current, 'allkeys-');
        } catch (Throwable) {
            $redis = false;
            $evicts = false;
        }

        return [
            Check::warn($this->t('redis'), $redis, $this->t('redis_hint')),
            Check::warn($this->t('redis_policy'), ! $evicts, $this->t('redis_policy_hint')),
            Check::warn($this->t('scheduler'), $this->heartbeat->isAlive(), $this->t('scheduler_hint', ['path' => $this->app->basePath()])),
        ];
    }

    private function disabled(string $function): bool
    {
        return in_array($function, array_map(trim(...), explode(',', (string) ini_get('disable_functions'))), true);
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function t(string $key, array $replace = []): string
    {
        $text = __('platform.install.check.'.$key, $replace);

        return is_string($text) ? $text : $key;
    }
}
