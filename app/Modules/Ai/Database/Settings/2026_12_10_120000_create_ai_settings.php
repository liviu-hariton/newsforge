<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/* Settings → AI: every feature off, no budget, no price, until the newsroom sets them (PLAN › AI features). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ai.features', []);
        $this->migrator->add('ai.prices', []);
        $this->migrator->add('ai.currency', 'USD');
        $this->migrator->add('ai.style', '');
    }

    public function down(): void
    {
        foreach (['features', 'prices', 'currency', 'style'] as $key) {
            $this->migrator->deleteIfExists('ai.'.$key);
        }
    }
};
