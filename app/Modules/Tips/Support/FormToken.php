<?php

declare(strict_types=1);

namespace App\Modules\Tips\Support;

/**
 * A signed, time-stamped token in the tip form, checked without a cookie or
 * anything about the sender: a tip must come from the form, not sooner than
 * a few seconds after it was shown, and not from a page a day old. It turns
 * away scripts that post blindly before the site-wide limit is counted.
 */
final class FormToken
{
    public const int MIN_SECONDS = 3;

    public const int MAX_SECONDS = 86_400;

    public static function issue(?int $at = null): string
    {
        $at ??= time();

        return $at.'.'.self::sign($at);
    }

    public static function valid(?string $token, ?int $now = null): bool
    {
        if ($token === null || preg_match('/^(\d{10})\.([a-f0-9]{64})$/', $token, $parts) !== 1) {
            return false;
        }

        $at = (int) $parts[1];
        $age = ($now ?? time()) - $at;

        return hash_equals(self::sign($at), $parts[2]) && $age >= self::MIN_SECONDS && $age <= self::MAX_SECONDS;
    }

    private static function sign(int $at): string
    {
        return hash_hmac('sha256', 'tip-form|'.$at, config()->string('app.key'));
    }
}
