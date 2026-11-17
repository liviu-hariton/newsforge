<?php

declare(strict_types=1);

namespace App\Modules\Platform\Drivers;

/**
 * Takes credentials, card data and readers' personal data out of a payload
 * before it is logged: the log is for support, and it needs neither a key
 * nor a reader's e-mail, phone, name, address or IP to explain a call.
 */
final class Redactor
{
    private const string PATTERN = '/pass(word)?|secret|token|api[_-]?key|private|signature|authori[sz]ation|card|pan|cvv|cvc|iban|cnp/i';

    /** Personal data (GDPR data minimisation): the whole value goes, nested blocks included. */
    private const string PERSONAL = '/e-?mail|phone|^name$|full_?name|first_?name|last_?name|^[fl]name$|address|billing|buyer|customer_?(details|ip|email|name)|^ip$|^client_?ip$|recipient/i';

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public static function redact(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            if (is_string($key) && (preg_match(self::PATTERN, $key) === 1 || preg_match(self::PERSONAL, $key) === 1)) {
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
