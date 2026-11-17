<?php

declare(strict_types=1);

namespace App\Modules\Membership\Payments\Drivers\Support;

/**
 * The signing scheme of the Romanian hosted-form card gateways (EuPlătesc,
 * LibraPay): each field written as its byte length and then its value, or
 * "-" for an empty optional one, then an HMAC with the merchant's key, which
 * the bank issues hex-encoded. Upper-case hex, as the banks compare it.
 */
final class GatewaySignature
{
    /** Length, then value. */
    public const string PREFIXED = 'prefixed';

    /** As it is (fixed markers). */
    public const string RAW = 'raw';

    /** Length and value, or "-" when empty. */
    public const string OPTIONAL = 'optional';

    /** @param list<array{0: string, 1: string}> $fields */
    public static function compose(array $fields): string
    {
        $data = '';

        foreach ($fields as [$kind, $value]) {
            $data .= match ($kind) {
                self::RAW => $value,
                self::OPTIONAL => $value === '' ? '-' : strlen($value).$value,
                default => strlen($value).$value,
            };
        }

        return $data;
    }

    public static function sign(string $data, string $hexKey, string $algorithm): string
    {
        $key = ctype_xdigit($hexKey) && strlen($hexKey) % 2 === 0 ? (string) hex2bin($hexKey) : $hexKey;

        return strtoupper(hash_hmac($algorithm, $data, $key));
    }

    public static function matches(string $expected, string $given): bool
    {
        return $given !== '' && hash_equals($expected, strtoupper(trim($given)));
    }
}
