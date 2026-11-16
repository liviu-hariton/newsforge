<?php

declare(strict_types=1);

namespace App\Modules\Platform\Scheduler;

/**
 * Keeps secrets out of stored task output: values after password, secret,
 * token or key labels, bearer tokens, and credentials inside URLs.
 */
final class OutputRedactor
{
    private const string MASK = '[redacted]';

    public static function redact(string $output): string
    {
        $patterns = [
            '/((?:password|passwd|secret|token|api[_-]?key|access[_-]?key|private[_-]?key)\s*[=:]\s*)(["\']?)[^\s"\',;]+\2/i' => '$1$2'.self::MASK.'$2',
            '/(Bearer\s+)[A-Za-z0-9\-._~+\/]+=*/i' => '$1'.self::MASK,
            '#(\b[a-z][a-z0-9+.\-]*://[^\s:/@]+:)[^\s@/]+@#i' => '$1'.self::MASK.'@',
        ];

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $output);
    }
}
