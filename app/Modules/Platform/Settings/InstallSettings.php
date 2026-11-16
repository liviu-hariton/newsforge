<?php

declare(strict_types=1);

namespace App\Modules\Platform\Settings;

use Spatie\LaravelSettings\Settings;

/** When the install wizard (or `newsforge:install`) finished. Null until then. */
final class InstallSettings extends Settings
{
    public ?string $installed_at = null;

    public static function group(): string
    {
        return 'install';
    }
}
