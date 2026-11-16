<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** A card on Settings, declared by the module that owns the screen. */
final readonly class SettingsSection
{
    /**
     * @param  string  $label  translation key of its name
     * @param  string  $description  translation key of one line about what it holds
     * @param  string  $permission  shown only to staff holding it
     */
    public function __construct(
        public string $label,
        public string $description,
        public string $route,
        public string $icon,
        public string $permission,
        public int $order = 100,
    ) {}
}
