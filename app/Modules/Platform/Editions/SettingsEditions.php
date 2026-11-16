<?php

declare(strict_types=1);

namespace App\Modules\Platform\Editions;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\EditionSettings;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Throwable;

final class SettingsEditions implements Editions
{
    /** @var array{default: string, locales: list<string>}|null */
    private ?array $settings = null;

    public function __construct(private readonly Application $app, private readonly Config $config) {}

    public function default(): string
    {
        return $this->settings()['default'];
    }

    public function enabled(): array
    {
        return $this->settings()['locales'];
    }

    public function isEnabled(string $locale): bool
    {
        return in_array($locale, $this->enabled(), true);
    }

    public function prefix(string $locale): string
    {
        return $locale === $this->default() ? '' : '/'.$locale;
    }

    public function current(): string
    {
        $locale = $this->app->getLocale();

        return $this->isEnabled($locale) ? $locale : $this->default();
    }

    /**
     * Read once per request (the binding is scoped); before the settings exist
     * (a fresh install) the app locale is the only edition.
     *
     * @return array{default: string, locales: list<string>}
     */
    private function settings(): array
    {
        if ($this->settings !== null) {
            return $this->settings;
        }

        $supported = array_values(array_filter((array) $this->config->get('newsforge.editions.locales', ['ro']), is_string(...)));

        try {
            $settings = $this->app->make(EditionSettings::class);
            $default = in_array($settings->default_locale, $supported, true) ? $settings->default_locale : ($supported[0] ?? 'ro');
            $locales = array_values(array_unique([$default, ...array_values(array_intersect($settings->locales, $supported))]));
        } catch (Throwable) {
            $locale = $this->config->get('app.locale');
            $default = is_string($locale) ? $locale : 'ro';
            $locales = [$default];
        }

        return $this->settings = ['default' => $default, 'locales' => $locales];
    }
}
