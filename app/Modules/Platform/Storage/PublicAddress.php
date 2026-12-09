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
            if (! self::isPublic($address)) {
                return null;
            }
        }

        return ['host' => $host, 'port' => (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)), 'ip' => $addresses[0]];
    }

    /**
     * Globally routable only: no private, loopback, link-local or reserved range, and no shared address space
     * (100.64.0.0/10, where VPNs such as Tailscale put their hosts). IPv6 forms that carry an IPv4 address
     * (IPv4-compatible ::/96, NAT64 64:ff9b::/96 and 64:ff9b:1::/48) are refused too.
     */
    public static function isPublic(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }

        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return true;
        }

        $bytes = (string) inet_pton($address);

        return ! str_starts_with($bytes, str_repeat("\0", 12))
            && ! str_starts_with($bytes, "\x00\x64\xff\x9b".str_repeat("\0", 8))
            && ! str_starts_with($bytes, "\x00\x64\xff\x9b\x00\x01");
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
