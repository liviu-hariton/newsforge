<?php

declare(strict_types=1);

namespace App\Modules\Api\Webhooks;

/**
 * Deliveries are signed as "t={unix time},v1={hex HMAC-SHA256 of "{t}.{body}"
 * with the endpoint's secret}": the receiver recomputes it, compares in
 * constant time and refuses a timestamp more than five minutes old.
 */
final class Signature
{
    public static function secret(): string
    {
        return 'whsec_'.rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function header(string $secret, int $timestamp, string $body): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    /** The receiver's check, as the docs show it (also used by the tests). */
    public static function verify(string $secret, string $header, string $body, int $now, int $tolerance = 300): bool
    {
        if (preg_match('/^t=(\d+),v1=([0-9a-f]{64})$/', $header, $m) !== 1 || abs($now - (int) $m[1]) > $tolerance) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $m[1].'.'.$body, $secret), $m[2]);
    }
}
