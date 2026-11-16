<?php

declare(strict_types=1);

namespace App\Modules\Platform\Drivers;

/** Takes credentials and card data out of a payload before it is logged. */
final class Redactor
{
    private const string PATTERN = '/pass(word)?|secret|token|api[_-]?key|private|signature|authori[sz]ation|card|pan|cvv|cvc|iban|cnp/i';

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public static function redact(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && preg_match(self::PATTERN, $key) === 1) {
                $clean[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $clean[$key] = self::redact($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
