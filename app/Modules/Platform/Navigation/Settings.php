<?php

declare(strict_types=1);

namespace App\Modules\Platform\Navigation;

use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\SettingsSection;

final class Settings implements SettingsSections
{
    /** @var list<SettingsSection> */
    private array $sections = [];

    public function add(SettingsSection $section): void
    {
        $this->sections[] = $section;
    }

    public function all(): array
    {
        $sections = $this->sections;
        usort($sections, static fn (SettingsSection $a, SettingsSection $b): int => $a->order <=> $b->order);

        return $sections;
    }
}
