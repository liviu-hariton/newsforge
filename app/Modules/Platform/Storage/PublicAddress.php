<?php

declare(strict_types=1);

namespace App\Modules\Platform\Storage;

use Closure;

/**
 * Decides whether the connection test may fetch a URL: only http(s) to a host
 * whose every address is public. Loopback, private, link-local and reserved
 * addresses are never fetched, so the test cannot be turned against the
 * server's own network. Returns the address to pin the request to, so a DNS
 * answer cannot change between this check and the request.
 */
final readonly class PublicAddress
{
    /** @var Closure(string): list<string> */
    private Closure $resolve;

    /** @param (Closure(string): list<string>)|null $resolve host => its IPv4 and IPv6 addresses */
    public function __construct(?Closure $resolve = null)
    {
        $this->resolve = $resolve ?? $this->dns(...);
    }

    /** @return array{host: string, port: int, ip: string}|null null when the URL must not be fetched */
    public function pin(string $url): ?array
    {
        $parts = parse_url($url);
        $scheme = is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        $host = is_array($parts) ? rtrim(strtolower($parts['host'] ?? ''), '.') : '';

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        $addresses = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false ? [trim($host, '[]')] : ($this->resolve)($host);

        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return ['host' => $host, 'port' => (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)), 'ip' => $addresses[0]];
    }

    /** @return list<string> */
    private function dns(string $host): array
    {
        $addresses = gethostbynamel($host) ?: [];

        foreach (dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (is_string($record['ipv6'] ?? null)) {
                $addresses[] = $record['ipv6'];
            }
        }

        return $addresses;
    }
}
