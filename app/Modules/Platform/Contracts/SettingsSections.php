<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\SettingsSection;

interface SettingsSections
{
    public function add(SettingsSection $section): void;

    /**
     * @return list<SettingsSection> by order
     */
    public function all(): array;
}
