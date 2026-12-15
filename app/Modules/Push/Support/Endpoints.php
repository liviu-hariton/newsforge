<?php

declare(strict_types=1);

namespace App\Modules\Push\Support;

/**
 * The browsers' push services. The server posts every alert to the address a browser gives, so only these hosts are
 * accepted: anything else could make the server call an address of an attacker's choosing.
 */
final class Endpoints
{
    /** Host suffixes of the push services of Chrome, Edge, Firefox, Safari and their kin. */
    public const array HOSTS = [
        'fcm.googleapis.com',
        'android.googleapis.com',
        'push.services.mozilla.com',
        'notify.windows.com',
        'push.apple.com',
    ];

    public static function allowed(string $endpoint): bool
    {
        $parts = parse_url($endpoint);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port']) || ! is_string($parts['host'] ?? null)) {
            return false;
        }

        $host = mb_strtolower($parts['host']);

        return array_any(self::HOSTS, fn (string $suffix): bool => $host === $suffix || str_ends_with($host, '.'.$suffix));
    }
}
