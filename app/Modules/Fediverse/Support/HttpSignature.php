<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Support;

use Carbon\CarbonImmutable;

/**
 * HTTP Signatures as the fediverse uses them (draft-cavage-http-signatures-12, rsa-sha256): outgoing posts are signed
 * over (request-target), host, date and digest; incoming ones are checked against the sender's published key.
 */
final class HttpSignature
{
    /** How far a request's Date may be from now. */
    public const int CLOCK_SKEW = 43_200;

    /**
     * The headers to send with a signed request: a POST signs its body's digest too. The Host header is left to the
     * HTTP client, which sends the address's own host, the one signed here.
     *
     * @return array<string, string>
     */
    public static function sign(string $method, string $url, ?string $body, string $keyId, string $privateKeyPem): array
    {
        $parts = parse_url($url);
        $host = is_array($parts) && is_string($parts['host'] ?? null) ? $parts['host'] : '';
        $path = (is_array($parts) && is_string($parts['path'] ?? null) ? $parts['path'] : '/').(is_array($parts) && is_string($parts['query'] ?? null) ? '?'.$parts['query'] : '');
        $headers = ['Date' => gmdate('D, d M Y H:i:s').' GMT'];
        $signed = '(request-target): '.mb_strtolower($method).' '.$path."\nhost: ".$host."\ndate: ".$headers['Date'];
        $names = '(request-target) host date';

        if ($body !== null) {
            $headers['Digest'] = 'SHA-256='.base64_encode(hash('sha256', $body, true));
            $signed .= "\ndigest: ".$headers['Digest'];
            $names .= ' digest';
        }

        $signature = '';
        openssl_sign($signed, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);
        $headers['Signature'] = sprintf('keyId="%s",algorithm="rsa-sha256",headers="%s",signature="%s"', $keyId, $names, base64_encode(is_string($signature) ? $signature : ''));

        return $headers;
    }

    /**
     * The Signature header's parts.
     *
     * @return array{keyId: string, headers: list<string>, signature: string}|null
     */
    public static function parse(string $header): ?array
    {
        preg_match_all('/(\w+)="([^"]*)"/', $header, $matches, PREG_SET_ORDER);
        $parts = [];

        foreach ($matches as $match) {
            $parts[$match[1]] = $match[2];
        }

        $signature = base64_decode($parts['signature'] ?? '', true);

        if (! isset($parts['keyId']) || $signature === false || $signature === '' || (isset($parts['algorithm']) && ! in_array($parts['algorithm'], ['rsa-sha256', 'hs2019'], true))) {
            return null;
        }

        $headers = array_values(array_filter(explode(' ', mb_strtolower($parts['headers'] ?? 'date')), static fn (string $name): bool => $name !== ''));

        return ['keyId' => $parts['keyId'], 'headers' => $headers, 'signature' => $signature];
    }

    /**
     * Whether a request was signed by the key, over the headers it names (which must include the request target, the
     * host, the date and, with a body, its digest), recently, and with a body that matches the digest.
     *
     * @param  array{keyId: string, headers: list<string>, signature: string}  $parsed
     * @param  array<string, string>  $headers  lower-case name => value
     */
    public static function verify(array $parsed, string $method, string $path, array $headers, string $body, string $publicKeyPem): bool
    {
        foreach (['(request-target)', 'host', 'date', 'digest'] as $required) {
            if (! in_array($required, $parsed['headers'], true)) {
                return false;
            }
        }

        $date = strtotime($headers['date'] ?? '');

        if ($date === false || abs(CarbonImmutable::now()->getTimestamp() - $date) > self::CLOCK_SKEW) {
            return false;
        }

        if (! hash_equals('SHA-256='.base64_encode(hash('sha256', $body, true)), $headers['digest'] ?? '')) {
            return false;
        }

        $lines = [];

        foreach ($parsed['headers'] as $name) {
            if ($name === '(request-target)') {
                $lines[] = '(request-target): '.mb_strtolower($method).' '.$path;
            } elseif (isset($headers[$name])) {
                $lines[] = $name.': '.$headers[$name];
            } else {
                return false;
            }
        }

        return openssl_verify(implode("\n", $lines), $parsed['signature'], $publicKeyPem, OPENSSL_ALGO_SHA256) === 1;
    }
}
