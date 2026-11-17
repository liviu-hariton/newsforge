<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use App\Modules\Search\Data\SearchDriver;
use App\Modules\Search\Settings\SearchSettings;
use GuzzleHttp\Client as Guzzle;
use Monolog\Level;
use Psr\Http\Client\ClientInterface;
use Typesense\Client;

/**
 * A Typesense cluster as Settings → Search describes it. The client has short
 * timeouts (a slow engine must not hold up the site; the failover answers
 * instead), never follows redirects and logs nothing to stdout.
 */
final readonly class TypesenseConnection
{
    /** @param list<string> $nodes node URLs, e.g. https://search-1.example.ro:8108 */
    public function __construct(
        public array $nodes,
        public string $apiKey,
        public string $collection = 'newsforge_articles',
        public float $timeout = 2.0,
    ) {}

    /** Null while the newsroom searches with PostgreSQL alone, or Typesense is not set up. */
    public static function fromSettings(SearchSettings $settings): ?self
    {
        if ($settings->driver !== SearchDriver::Typesense->value || $settings->nodes === [] || in_array($settings->api_key, [null, ''], true)) {
            return null;
        }

        return new self(array_values($settings->nodes), $settings->api_key, $settings->collection, $settings->timeout);
    }

    /**
     * A node URL taken apart, or null when it is not an http(s) address.
     *
     * @return array{host: string, port: string, protocol: string, path: string}|null
     */
    public static function node(string $url): ?array
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || ! isset($parts['host']) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true) || isset($parts['user']) || isset($parts['query'])) {
            return null;
        }

        if (self::linkLocal($parts['host'])) {
            return null;
        }

        $protocol = $parts['scheme'];

        return ['host' => $parts['host'], 'port' => (string) ($parts['port'] ?? ($protocol === 'https' ? 443 : 8108)), 'protocol' => $protocol, 'path' => rtrim($parts['path'] ?? '', '/')];
    }

    /** What the index is built for: the cluster and the alias. A new API key needs no rebuild. */
    public function fingerprint(): string
    {
        $nodes = array_map(static fn (string $url): string => implode('|', self::node($url) ?? [$url]), $this->nodes);
        sort($nodes);

        return hash('sha256', implode(',', $nodes).'#'.$this->collection);
    }

    /** The same connection to one node only, to check each node on its own. */
    public function only(string $node): self
    {
        return new self([$node], $this->apiKey, $this->collection, $this->timeout);
    }

    public function client(?ClientInterface $http = null): Client
    {
        $nodes = array_values(array_filter(array_map(self::node(...), $this->nodes)));

        return new Client([
            'nodes' => $nodes,
            'api_key' => $this->apiKey,
            'num_retries' => max(1, count($nodes)),
            'retry_interval_seconds' => 0.1,
            'healthcheck_interval_seconds' => 15,
            'log_level' => Level::Emergency->value,
            'client' => $http ?? new Guzzle(['timeout' => $this->timeout, 'connect_timeout' => min(1.0, $this->timeout), 'allow_redirects' => false]),
        ]);
    }

    /**
     * Link-local addresses (169.254.0.0/16, fe80::/10) hold cloud metadata
     * services and never a search node. Private and loopback addresses stay
     * allowed: Typesense usually runs next to the site or on a private network.
     */
    private static function linkLocal(string $host): bool
    {
        $host = trim($host, '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        return array_any($addresses, fn (string $address): bool => str_starts_with($address, '169.254.') || preg_match('/^fe[89ab][0-9a-f]:/i', $address) === 1);
    }
}
