<?php

declare(strict_types=1);

namespace App\Modules\Social\Drivers;

use App\Modules\Platform\Data\CredentialField;

/** The settings every social account has, after its own sign-in fields. */
final class Fields
{
    /**
     * @param  list<CredentialField>  $own
     * @return list<CredentialField>
     */
    public static function with(array $own): array
    {
        return [
            ...$own,
            CredentialField::switch('auto', 'social.integration.auto', 'social.integration.auto_help'),
            CredentialField::text('editions', 'social.integration.editions', required: false, help: 'social.integration.editions_help'),
        ];
    }
}
