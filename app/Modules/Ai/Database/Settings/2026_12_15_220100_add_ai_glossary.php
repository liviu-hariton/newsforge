<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The newsroom's glossary for AI translations (Settings → AI). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ai.glossary', '');
    }
};
