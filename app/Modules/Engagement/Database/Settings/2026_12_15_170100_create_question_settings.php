<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('questions.enabled', true);
        $this->migrator->add('questions.on_stories', true);
    }
};
