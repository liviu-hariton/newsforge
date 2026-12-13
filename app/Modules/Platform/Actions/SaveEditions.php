<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Modules\Platform\Settings\EditionSettings;
use Illuminate\Contracts\Config\Repository as Config;
use InvalidArgumentException;

/**
 * Which language editions the newsroom publishes (PLAN › Language editions):
 * the main one at the bare address, the others under /{locale}. Only languages
 * the interface ships can be switched on; the main one is always on.
 */
final readonly class SaveEditions
{
    public function __construct(private EditionSettings $settings, private Config $config) {}

    /**
     * @param  list<string>  $locales  the other editions to publish (the main one is added)
     */
    public function handle(string $default, array $locales): void
    {
        $supported = self::supported($this->config);

        if (! in_array($default, $supported, true)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a language Newsforge ships.', $default));
        }

        // Kept in the shipped order, so the language switcher always lists them the same way.
        $wanted = [$default, ...$locales];
        $this->settings->default_locale = $default;
        $this->settings->locales = array_values(array_unique([$default, ...array_values(array_filter($supported, static fn (string $locale): bool => in_array($locale, $wanted, true)))]));
        $this->settings->save();
    }

    /** @return list<string> */
    public static function supported(Config $config): array
    {
        return array_values(array_filter((array) $config->get('newsforge.editions.locales', ['ro']), is_string(...)));
    }
}
