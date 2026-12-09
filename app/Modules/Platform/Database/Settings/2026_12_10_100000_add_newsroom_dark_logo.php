<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The logo for the dark theme; without one the light logo is used in both.
        $this->migrator->add('newsroom.logo_dark_path');
    }
};
