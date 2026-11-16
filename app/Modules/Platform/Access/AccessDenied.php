<?php

declare(strict_types=1);

namespace App\Modules\Platform\Access;

use Illuminate\Validation\ValidationException;

/**
 * A change RoleGuard refuses, reported on the form field it concerns so the
 * person sees why (rather than a bare 403).
 */
final class AccessDenied
{
    public static function on(string $field, string $messageKey): ValidationException
    {
        $message = __('platform.access.'.$messageKey);

        return ValidationException::withMessages([$field => is_string($message) ? $message : $messageKey]);
    }
}
