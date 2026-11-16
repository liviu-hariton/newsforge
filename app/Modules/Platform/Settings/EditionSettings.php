<?php

declare(strict_types=1);

namespace App\Modules\Platform\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The newsroom's language editions (PLAN › Language editions): the default
 * one at the bare URL, the others under /{locale}. Only locales the interface
 * ships (config newsforge.editions.locales) can be switched on.
 */
final class EditionSettings extends Settings
{
    public string $default_locale = 'ro';

    /** @var list<string> */
    public array $locales = ['ro'];

    public static function group(): string
    {
        return 'editions';
    }
}
