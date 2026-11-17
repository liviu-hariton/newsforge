<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('donations.enabled', false);
        $this->migrator->add('donations.amounts', '25,50,100');
        $this->migrator->add('donations.minimum', 5);
        $this->migrator->add('donations.monthly', true);
        $this->migrator->add('donations.supporters_page', true);
    }

    public function down(): void
    {
        foreach (['enabled', 'amounts', 'minimum', 'monthly', 'supporters_page'] as $key) {
            $this->migrator->deleteIfExists('donations.'.$key);
        }
    }
};
